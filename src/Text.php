<?php

declare(strict_types=1);

namespace KaririCode\Email;

/**
 * The text checks the model shares: valid UTF-8, one line, plain ASCII.
 * A header that a recipient's software splits on a stray CR or LF is the
 * root of header injection (CWE-93), so every value that reaches a header
 * passes through isLine() first.
 *
 * Preconditions: none; every check returns false rather than throwing.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Text::isLine("Order 42");        // true
 *     Text::isLine("Hi\r\nBcc: x");    // false
 *
 * References: RFC 3629 (UTF-8); RFC 5322 §2.2; CWE-93; ADR-001.
 *
 * @see https://cwe.mitre.org/data/definitions/93.html
 *
 * @internal
 */
final readonly class Text
{
    /** Whether the bytes are well-formed UTF-8. */
    public static function isUtf8(string $text): bool
    {
        return preg_match('//u', $text) === 1;
    }

    /** Whether the text is UTF-8 without C0 control characters (CR, LF and NUL among them) or DEL. */
    public static function isLine(string $text): bool
    {
        return preg_match('/\A[^\x00-\x1F\x7F]*\z/u', $text) === 1;
    }

    /** Whether every byte is printable ASCII or a space. */
    public static function isPrintableAscii(string $text): bool
    {
        return preg_match('/\A[\x20-\x7E]*\z/', $text) === 1;
    }
}
