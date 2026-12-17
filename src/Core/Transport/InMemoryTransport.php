<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Transport;

use KaririCode\Email\Core\Mime\MimeMessage;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\SentMessage;
use Override;

/**
 * Keeps every message it is given instead of sending it, so an
 * application's tests can see what would have gone out: the Email and the
 * bytes the writer made of it. It writes each message, so a message that
 * SmtpTransport would refuse before connecting is refused here too.
 *
 * Preconditions: none.
 *
 * Thread-safety: mutable; one instance per test, never shared between
 * concurrent sends.
 *
 * Side effects: keeps each message in memory for the life of the instance.
 *
 * Example:
 *
 *     $transport = new InMemoryTransport();
 *     $service->register('ana@example.net');
 *     $transport->emails[0]->subject;   // "Welcome"
 *
 * References: ADR-004.
 *
 * @see https://github.com/KaririCode-PHP/email/blob/main/docs/adr/ADR-004-delivery-outcomes-and-failover.md
 *
 * @api
 */
final class InMemoryTransport implements Transport
{
    /** @var list<Email> */
    public private(set) array $emails = [];

    /** @var list<MimeMessage> */
    public private(set) array $messages = [];

    public function __construct(private readonly MimeWriter $writer = new MimeWriter()) {}

    /** @throws InvalidMessageException when the writer refuses the message */
    #[Override]
    public function send(Email $email): SentMessage
    {
        $message = $this->writer->write($email);
        $this->emails[] = $email;
        $this->messages[] = $message;

        return new SentMessage(messageId: $message->messageId, sender: $email->sender(), recipients: $email->recipients(), bytes: strlen($message->raw));
    }
}
