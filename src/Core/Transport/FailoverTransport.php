<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Transport;

use KaririCode\Email\Email;
use KaririCode\Email\Exception\AllTransportsFailedException;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\Exception\NoTransportsException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\SentMessage;
use Override;

/**
 * Tries transports in order and returns the first success. It moves to the
 * next transport only after a failure that leaves the message undelivered
 * and may pass elsewhere: the server could not be reached or broke the
 * protocol before the data, deferred the message, timed out before the
 * data, or refused the credentials. A rejected message, an invalid one, a
 * configuration error or a DeliveryUncertainException ends the attempt at
 * once: another server would refuse the same message, or deliver it twice.
 *
 * Preconditions: at least one transport.
 *
 * Thread-safety: immutable; as safe as the transports it holds.
 *
 * Side effects: those of the transports it calls.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Smtp\Connection;
 * use KaririCode\Email\Core\Smtp\Connector;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\SmtpTransport;
 * use KaririCode\Email\Core\Transport\FailoverTransport;
 * use KaririCode\Email\Core\Transport\InMemoryTransport;
 * use KaririCode\Email\Email;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = ['421 4.3.2 Shutting down'];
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
 * $primary = new SmtpTransport(SmtpSettings::unencrypted(), connector: $server);
 * $backup = new InMemoryTransport();
 *
 * new FailoverTransport($primary, $backup)->send($email);
 * assert(count($backup->emails) === 1);
 * ```
 *
 * References: ADR-004.
 *
 * @see https://github.com/KaririCode-PHP/email/blob/main/docs/adr/ADR-004-delivery-outcomes-and-failover.md
 *
 * @api
 */
final readonly class FailoverTransport implements Transport
{
    /** @var non-empty-list<Transport> */
    public array $transports;

    /** @throws MailConfigurationException when no transport is given */
    public function __construct(Transport ...$transports)
    {
        $transports = array_values($transports);

        if ($transports === []) {
            throw NoTransportsException::inFailover();
        }

        $this->transports = $transports;
    }

    /**
     * @throws AllTransportsFailedException when every transport failed over
     * @throws MailException                when a transport failed in a way that ends the attempt
     */
    #[Override]
    public function send(Email $email): SentMessage
    {
        $last = null;

        foreach ($this->transports as $transport) {
            try {
                return $transport->send($email);
            } catch (ConnectionFailedException|DeliveryDeferredException|SmtpTimeoutException|SmtpProtocolException|AuthenticationFailedException $failure) {
                $last = $failure;
            }
        }

        throw AllTransportsFailedException::after(count($this->transports), $last);
    }
}
