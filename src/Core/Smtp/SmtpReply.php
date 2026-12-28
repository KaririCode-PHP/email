<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

/**
 * A reply of an SMTP server: its three-digit code and the text of each of
 * its lines. Delivery failures carry the reply that caused them, so an
 * application can log the server's words and the enhanced status code
 * (RFC 3463) without parsing exception messages.
 *
 * Preconditions: the code is from 200 to 599; the lines hold the text after
 * the code and its separator, at least one, possibly empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\SmtpReply;
 *
 * $reply = new SmtpReply(550, ['5.1.1 User unknown']);
 *
 * assert($reply->enhancedCode() === '5.1.1');
 * assert($reply->summary() === '550 5.1.1');
 * assert(!$reply->isTransient());
 * ```
 *
 * References: RFC 5321 §4.2; RFC 3463 (enhanced status codes); RFC 2034
 * (ENHANCEDSTATUSCODES); ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2
 *
 * @api
 */
final readonly class SmtpReply
{
    /** @param non-empty-list<string> $lines */
    public function __construct(public int $code, public array $lines) {}

    /** The enhanced status code that opens the first line, such as "5.1.1", or null when there is none. */
    public function enhancedCode(): ?string
    {
        return preg_match('/\A([245]\.\d{1,3}\.\d{1,3})(?:\s|\z)/', $this->lines[0], $match) === 1 ? $match[1] : null;
    }

    /** The code and, when the server sent one, the enhanced code: "550 5.1.1". */
    public function summary(): string
    {
        $enhanced = $this->enhancedCode();

        return $enhanced === null ? (string) $this->code : $this->code . ' ' . $enhanced;
    }

    /** The text of the lines, joined by line feeds. */
    public function text(): string
    {
        return implode("\n", $this->lines);
    }

    /** Whether the code is 4xx: the server asks to try again later. */
    public function isTransient(): bool
    {
        return $this->code >= 400 && $this->code < 500;
    }

    /** Whether the code is 2xx: the command succeeded. */
    public function isSuccess(): bool
    {
        return $this->code >= 200 && $this->code < 300;
    }
}
