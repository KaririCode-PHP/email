<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Transport;

use KaririCode\Email\Email;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\SentMessage;

/**
 * Hands a message to whatever delivers it. An application depends on this
 * interface and picks SmtpTransport, a FailoverTransport over several, or
 * InMemoryTransport in its tests.
 *
 * Preconditions: send() either returns once the message is accepted for
 * delivery or throws a MailException whose family says whether to retry:
 * Validation and Configuration need a change, Runtime may pass, and
 * DeliveryUncertainException means the message may already be on its way.
 *
 * Thread-safety: an implementation states its own.
 *
 * Side effects: an implementation states its own; SmtpTransport does
 * network I/O.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Transport\InMemoryTransport;
 * use KaririCode\Email\Core\Transport\Transport;
 * use KaririCode\Email\Email;
 *
 * $notify = static fn (Transport $transport, Email $email): string => $transport->send($email)->messageId;
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $transport = new InMemoryTransport();
 *
 * assert($notify($transport, $email) === $transport->messages[0]->messageId);
 * ```
 *
 * References: ADR-004.
 *
 * @see https://github.com/KaririCode-PHP/email/blob/main/docs/adr/ADR-004-delivery-outcomes-and-failover.md
 *
 * @api
 */
interface Transport
{
    /** @throws MailException */
    public function send(Email $email): SentMessage;
}
