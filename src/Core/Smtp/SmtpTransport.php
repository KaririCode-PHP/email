<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Core\Transport\Transport;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\SentMessage;
use Override;

/**
 * Sends each message over its own SMTP connection: it writes the message,
 * connects, runs the dialog the settings ask for (STARTTLS, AUTH) and
 * closes the connection whatever happens. The message is written before
 * the connection opens, so a message that cannot be sent never reaches the
 * network.
 *
 * Preconditions: the settings name a server that accepts mail from this
 * client; the message has a recipient and a body.
 *
 * Thread-safety: immutable; each send() uses its own connection.
 *
 * Side effects: network I/O; reads the clock and the randomizer through
 * the writer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Smtp\Connection;
 * use KaririCode\Email\Core\Smtp\Connector;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\SmtpTransport;
 * use KaririCode\Email\Email;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250 ok',
 *                 '250 ok',
 *                 '250 ok',
 *                 '354 go ahead',
 *                 '250 queued',
 *                 '221 bye',
 *             ];
 *             public function write(string $data): void {}
 *             public function readLine(): string
 *             {
 *                 return (string) array_shift($this->replies);
 *             }
 *             public function startTls(): void {}
 *             public function close(): void {}
 *         };
 *     }
 * };
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $transport = new SmtpTransport(SmtpSettings::unencrypted(), connector: $server);
 * $sent = $transport->send($email);
 *
 * assert($sent->sender->address === 'shop@example.org');
 * assert($sent->bytes > 0);
 * ```
 *
 * References: RFC 5321; RFC 6409; RFC 3207; RFC 4954; ADR-003; ADR-004.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321
 *
 * @api
 */
final readonly class SmtpTransport implements Transport
{
    public function __construct(
        public SmtpSettings $settings,
        private MimeWriter $writer = new MimeWriter(),
        private Connector $connector = new StreamConnector(),
    ) {}

    /**
     * @throws InvalidMessageException|MailConfigurationException|ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException|AuthenticationFailedException|DeliveryDeferredException|DeliveryRejectedException|DeliveryUncertainException
     */
    #[Override]
    public function send(Email $email): SentMessage
    {
        $message = $this->writer->write($email);
        $recipients = $email->recipients();
        $connection = $this->connector->connect($this->settings);

        try {
            $session = new SmtpSession($connection, $this->settings);
            $session->deliver(sender: $email->sender(), recipients: $recipients, raw: $message->raw, capabilities: $session->open());
            $session->quit();
        } finally {
            $connection->close();
        }

        return new SentMessage(messageId: $message->messageId, sender: $email->sender(), recipients: $recipients, bytes: strlen($message->raw));
    }
}
