<?php

declare(strict_types=1);

namespace KaririCode\Email;

/**
 * What a transport reports once the server accepted a message: the
 * Message-ID it carries, the envelope sender, the recipients the server
 * accepted and the size of the data sent. The Message-ID is the key that
 * ties the message to bounces and to the recipient's copy.
 *
 * Preconditions: built by a transport after the server's final positive
 * reply; recipients are those of the envelope, Bcc included, each once.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $sent = $transport->send($email);
 *     $sent->messageId;   // "<3f9c…@example.org>"
 *
 * References: RFC 5322 §3.6.4 (Message-ID); RFC 5321 §3.3 (the envelope);
 * ADR-004.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.6.4
 *
 * @api
 */
final readonly class SentMessage
{
    /**
     * @param string        $messageId  the Message-ID header, angle brackets included
     * @param list<Address> $recipients the envelope recipients, each once
     * @param int           $bytes      the size of the message as written, before dot-stuffing
     */
    public function __construct(
        public string $messageId,
        public Address $sender,
        public array $recipients,
        public int $bytes,
    ) {}
}
