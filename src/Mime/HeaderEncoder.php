<?php

declare(strict_types=1);

namespace KaririCode\Email\Mime;

use KaririCode\Email\Address;
use KaririCode\Email\Text;

/**
 * Writes header fields the way RFC 5322 and MIME ask: folded near 78
 * characters, ASCII on the wire, text outside ASCII as RFC 2047 encoded
 * words, filenames outside ASCII as RFC 2231 parameters. Every value it
 * receives has been checked to hold no line break, so folding is the only
 * place where a CRLF enters a header.
 *
 * Preconditions: values are UTF-8 on one line (the model checks them);
 * a field name is printable ASCII without a colon.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     HeaderEncoder::unstructured('Subject', 'Pedido nº 42');
 *     // "Subject: =?UTF-8?B?UGVkaWRvIG7CuiA0Mg==?="
 *
 * References: RFC 5322 §2.2.3 (folding) and §3.2.5 (phrases); RFC 2047
 * §2, §5 and §6.2; RFC 2231 §4; ADR-002.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2047
 *
 * @internal
 */
final readonly class HeaderEncoder
{
    /** The length a folded line keeps to where whitespace allows (RFC 5322 §2.1.1). */
    public const int LINE = 78;

    /** Bytes of UTF-8 per encoded word: 56 characters of base64, 68 with the delimiters. */
    private const int WORD_BYTES = 42;

    private const string ATOM = "[A-Za-z0-9!#$%&'*+\\/=?^_`{|}~-]+";

    /** A field of free text, such as Subject: plain when it can stay ASCII, encoded words when not. */
    public static function unstructured(string $name, string $value): string
    {
        $plain = Text::isPrintableAscii($value)
            && !str_contains($value, '=?')
            && self::longestWord($value) + strlen($name) + 2 <= self::LINE;

        return self::fold($name . ': ' . ($plain ? $value : self::encodedWords($value)));
    }

    /** A field the application added: ASCII as written, folded; text outside ASCII as encoded words. */
    public static function custom(string $name, string $value): string
    {
        return self::fold($name . ': ' . (Text::isPrintableAscii($value) ? $value : self::encodedWords($value)));
    }

    /**
     * A field that lists mailboxes, such as To or Reply-To.
     *
     * @param non-empty-list<Address> $addresses
     */
    public static function mailboxes(string $name, array $addresses): string
    {
        return self::fold($name . ': ' . implode(', ', array_map(self::mailbox(...), $addresses)));
    }

    /** One mailbox: the address alone, or the display name and the address in angle brackets. */
    public static function mailbox(Address $address): string
    {
        return $address->name === null ? $address->address : self::phrase($address->name) . ' <' . $address->address . '>';
    }

    /** A parameter of Content-Type or Content-Disposition: a quoted string, or RFC 2231 for text outside ASCII. */
    public static function parameter(string $attribute, string $value): string
    {
        if (Text::isPrintableAscii($value)) {
            return $attribute . '="' . addcslashes($value, '"\\') . '"';
        }

        return $attribute . "*=UTF-8''" . (string) preg_replace_callback(
            '/[^A-Za-z0-9!#$&+\-.^_`|~]/',
            static fn(array $byte): string => '%' . strtoupper(bin2hex($byte[0])),
            $value,
        );
    }

    /** Text as RFC 2047 encoded words of at most 42 bytes of UTF-8 each, split between characters. */
    public static function encodedWords(string $text): string
    {
        preg_match_all('/./su', $text, $characters);
        $words = [];
        $chunk = '';

        foreach ($characters[0] as $character) {
            if ($chunk !== '' && strlen($chunk) + strlen($character) > self::WORD_BYTES) {
                $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
                $chunk = '';
            }

            $chunk .= $character;
        }

        if ($chunk !== '') {
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
        }

        return implode(' ', $words);
    }

    /** A header line folded at spaces so each line keeps to 78 characters where the words allow. */
    public static function fold(string $line): string
    {
        if (strlen($line) <= self::LINE) {
            return $line;
        }

        $folded = '';
        $current = '';

        foreach (explode(' ', $line) as $word) {
            // A run of spaces stays on its line, so no continuation line is blank.
            if ($current === '' || $word === '') {
                $current .= $current === '' ? $word : ' ';

                continue;
            }

            // A word too long for a line of its own stays where it is: folding
            // before it would leave the field name alone and gain nothing.
            if (strlen($current) + 1 + strlen($word) > self::LINE && strlen($word) < self::LINE) {
                $folded .= $current . "\r\n";
                $current = ' ' . $word;

                continue;
            }

            $current .= ' ' . $word;
        }

        return $folded . $current;
    }

    /** A display name: atoms as they are, other ASCII as a quoted string, the rest as encoded words. */
    private static function phrase(string $name): string
    {
        if (preg_match('/\A' . self::ATOM . '(?: ' . self::ATOM . ')*\z/', $name) === 1 && !str_contains($name, '=?')) {
            return $name;
        }

        if (Text::isPrintableAscii($name)) {
            return '"' . addcslashes($name, '"\\') . '"';
        }

        return self::encodedWords($name);
    }

    private static function longestWord(string $value): int
    {
        return max(0, ...array_map(strlen(...), explode(' ', $value)));
    }
}
