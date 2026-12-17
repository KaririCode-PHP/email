<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Mime;

/**
 * A message as the writer wrote it: its Message-ID and the bytes of the
 * whole message, headers and body, as RFC 5322 and MIME lay them out. A
 * transport sends these bytes; an application may also store them as an
 * .eml file or hand them to another mailer.
 *
 * Preconditions: built by MimeWriter. The raw message is 7-bit ASCII, its
 * lines end in CRLF and none is longer than 998 octets.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $message = new MimeWriter()->write($email);
 *     file_put_contents('order-42.eml', $message->raw);
 *
 * References: RFC 5322 §2.1 and §2.1.1; RFC 2045; ADR-002.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-2.1.1
 *
 * @api
 */
final readonly class MimeMessage
{
    /**
     * @param string $messageId the Message-ID header's value, angle brackets included
     * @param string $raw       the whole message, lines ending in CRLF
     */
    public function __construct(public string $messageId, public string $raw) {}
}
