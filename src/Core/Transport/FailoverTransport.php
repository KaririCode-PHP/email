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
 *     $transport = new FailoverTransport(new SmtpTransport($primary), new SmtpTransport($backup));
 *     $transport->send($email);   // the backup only when the primary failed over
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
