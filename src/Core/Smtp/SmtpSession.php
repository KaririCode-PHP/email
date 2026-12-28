<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Address;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\GreetingRefusedException;
use KaririCode\Email\Exception\InconsistentReplyException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MalformedReplyException;
use KaririCode\Email\Exception\MessageTooLargeException;
use KaririCode\Email\Exception\NoCommonMechanismException;
use KaririCode\Email\Exception\ReplyTooLongException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\Exception\StartTlsUnavailableException;
use KaririCode\Email\Exception\UnexpectedReplyException;

/**
 * The SMTP dialog on one connection: the greeting, EHLO, STARTTLS and EHLO
 * again, AUTH, then one transaction of MAIL, RCPT for each recipient, DATA
 * and the dot-stuffed message. Every reply is read in full and checked
 * against the grammar of RFC 5321 before its code is believed; once the
 * message data is sent, anything but a reply that accepts or refuses it
 * becomes a DeliveryUncertainException, so no caller resends a message the
 * server may have taken.
 *
 * Preconditions: the connection is fresh; deliver() follows open(); the
 * raw message is 7-bit with CRLF line ends, as MimeWriter writes it.
 *
 * Thread-safety: belongs to one connection.
 *
 * Side effects: network I/O through the connection.
 *
 * Example:
 *
 *     $session = new SmtpSession($connection, $settings);
 *     $session->deliver($email->sender(), $email->recipients(), $message->raw, $session->open());
 *
 * References: RFC 5321 §3.3, §4.1.1, §4.2 and §4.5.2 (transparency);
 * RFC 3207 §4.2; RFC 4954 §4; ADR-003; ADR-004.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-3.3
 *
 * @internal
 */
final readonly class SmtpSession
{
    /** The most lines a reply may have; a server that sends more is broken or hostile. */
    public const int MAX_REPLY_LINES = 100;

    public function __construct(private Connection $connection, private SmtpSettings $settings) {}

    /**
     * Reads the greeting, says EHLO, upgrades with STARTTLS and authenticates, as the settings ask.
     *
     * @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|DeliveryDeferredException|DeliveryRejectedException|AuthenticationFailedException|MailConfigurationException
     */
    public function open(): Capabilities
    {
        $greeting = $this->read();

        if ($greeting->code !== 220) {
            throw GreetingRefusedException::withReply($greeting);
        }

        $capabilities = $this->ehlo();

        if ($this->settings->encryption === Encryption::StartTls) {
            if (!$capabilities->has('STARTTLS')) {
                throw StartTlsUnavailableException::notOffered();
            }

            $this->expect(line: 'STARTTLS', code: 220, command: 'STARTTLS');
            $this->connection->startTls();
            $capabilities = $this->ehlo();
        }

        if ($this->settings->credentials !== null) {
            $this->authenticate($this->settings->credentials, $capabilities);
        }

        return $capabilities;
    }

    /**
     * Sends one message: MAIL, RCPT for each recipient, DATA and the dot-stuffed data.
     *
     * @param list<Address> $recipients each mailbox once, at least one (MimeWriter refuses a message without)
     *
     * @return SmtpReply the server's reply to the end of the data
     *
     * @throws InvalidMessageException|ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|DeliveryDeferredException|DeliveryRejectedException|DeliveryUncertainException
     */
    public function deliver(Address $sender, array $recipients, string $raw, Capabilities $capabilities): SmtpReply
    {
        $limit = $capabilities->sizeLimit();

        if ($limit !== null && strlen($raw) > $limit) {
            throw MessageTooLargeException::beyondServerLimit(bytes: strlen($raw), limit: $limit);
        }

        $this->expect(line: 'MAIL FROM:<' . $sender->address . '>' . ($limit === null ? '' : ' SIZE=' . strlen($raw)), code: 250, command: 'MAIL');

        foreach ($recipients as $index => $recipient) {
            $reply = $this->command('RCPT TO:<' . $recipient->address . '>');

            if ($reply->code !== 250 && $reply->code !== 251) {
                $this->reset();

                throw $reply->code >= 500 ? DeliveryRejectedException::recipient(position: $index + 1, count: count($recipients), reply: $reply) : self::failure('RCPT', $reply);
            }
        }

        $this->expect(line: 'DATA', code: 354, command: 'DATA');
        $this->connection->write((string) preg_replace('/^\./m', '..', $raw) . (str_ends_with($raw, "\r\n") ? '' : "\r\n") . ".\r\n");

        return $this->finish();
    }

    /** Ends the session politely; a server that is already gone changes nothing. */
    public function quit(): void
    {
        try {
            $this->command('QUIT');
        } catch (ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException) {
            // The message is already accepted: the end of the session cannot fail the send.
        }
    }

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|DeliveryDeferredException|DeliveryRejectedException|AuthenticationFailedException|MailConfigurationException */
    private function authenticate(SmtpCredentials $credentials, Capabilities $capabilities): void
    {
        $mechanism = self::mechanism($credentials, $capabilities);
        $responses = $credentials->responses($mechanism);

        if ($mechanism === AuthMechanism::Login) {
            $reply = $this->command('AUTH LOGIN');
        } else {
            $reply = $this->command('AUTH ' . $mechanism->value . ' ' . array_shift($responses));
        }

        // Each response answers a challenge; once the server stops challenging, the rest stay unsent.
        foreach ($responses as $response) {
            if ($reply->code === 334) {
                $reply = $this->command($response);
            }
        }

        if ($reply->code === 334) {
            // XOAUTH2 reports a refusal as a challenge; an empty response ends the exchange (RFC 7628 §3.2.3).
            $reply = $this->command('');
        }

        if ($reply->code !== 235) {
            throw $reply->isTransient() ? DeliveryDeferredException::byReply('AUTH', $reply) : AuthenticationFailedException::rejected($reply);
        }
    }

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|DeliveryDeferredException|DeliveryRejectedException */
    private function ehlo(): Capabilities
    {
        return Capabilities::fromEhlo($this->expect(line: 'EHLO ' . $this->settings->localDomain, code: 250, command: 'EHLO'));
    }

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|DeliveryDeferredException|DeliveryRejectedException */
    private function expect(string $line, int $code, string $command): SmtpReply
    {
        $reply = $this->command($line);

        if ($reply->code !== $code) {
            throw self::failure($command, $reply);
        }

        return $reply;
    }

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException */
    private function command(string $line): SmtpReply
    {
        $this->connection->write($line . "\r\n");

        return $this->read();
    }

    /** @throws DeliveryUncertainException|DeliveryDeferredException|DeliveryRejectedException */
    private function finish(): SmtpReply
    {
        try {
            $reply = $this->read();
        } catch (ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException $failure) {
            throw DeliveryUncertainException::afterData($failure);
        }

        if ($reply->isSuccess()) {
            return $reply;
        }

        $failure = self::failure('DATA', $reply);

        // A code that neither accepts nor refuses the message says nothing of where it is.
        throw $failure instanceof SmtpProtocolException ? DeliveryUncertainException::afterData($failure) : $failure;
    }

    /** Cancels the transaction after a refused recipient; a failure here changes nothing. */
    private function reset(): void
    {
        try {
            $this->command('RSET');
        } catch (ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException) {
            // The refusal is what the caller needs to know.
        }
    }

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException */
    private function read(): SmtpReply
    {
        $code = null;
        $lines = [];

        do {
            if (count($lines) === self::MAX_REPLY_LINES) {
                throw ReplyTooLongException::tooManyLines(self::MAX_REPLY_LINES);
            }

            if (preg_match('/\A(?<code>[2-5]\d\d)(?:(?<separator>[ -])(?<text>.*))?\z/', $this->connection->readLine(), $match) !== 1) {
                throw MalformedReplyException::line();
            }

            if ($code !== null && (int) $match['code'] !== $code) {
                throw InconsistentReplyException::codes();
            }

            $code = (int) $match['code'];
            $lines[] = $match['text'] ?? '';
        } while (($match['separator'] ?? '') === '-');

        return new SmtpReply($code, $lines);
    }

    /** @throws MailConfigurationException when the server offers none of the credentials' mechanisms */
    private static function mechanism(SmtpCredentials $credentials, Capabilities $capabilities): AuthMechanism
    {
        $offered = $capabilities->authMechanisms();

        foreach ($credentials->mechanisms() as $mechanism) {
            if (in_array($mechanism->value, $offered, true)) {
                return $mechanism;
            }
        }

        throw NoCommonMechanismException::withServer();
    }

    private static function failure(string $command, SmtpReply $reply): DeliveryRejectedException|DeliveryDeferredException|SmtpProtocolException
    {
        return match (true) {
            $reply->code >= 500 => DeliveryRejectedException::byReply($command, $reply),
            $reply->code >= 400 => DeliveryDeferredException::byReply($command, $reply),
            default => UnexpectedReplyException::toCommand($command, $reply->code),
        };
    }
}
