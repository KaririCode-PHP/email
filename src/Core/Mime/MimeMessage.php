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
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Mime\MimeWriter;
 * use KaririCode\Email\Email;
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $message = new MimeWriter()->write($email);
 *
 * $file = sys_get_temp_dir() . '/order-42.eml';
 * file_put_contents($file, $message->raw);
 * assert(str_contains((string) file_get_contents($file), 'Message-ID: ' . $message->messageId));
 * unlink($file);
 * ```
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
