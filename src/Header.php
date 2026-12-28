<?php

declare(strict_types=1);

namespace KaririCode\Email;

use KaririCode\Email\Exception\InvalidHeaderNameException;
use KaririCode\Email\Exception\InvalidHeaderValueException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\ReservedHeaderException;

/**
 * A header field the application adds to a message, such as List-Unsubscribe
 * or X-Campaign. The name and the value are checked when built, so no value
 * can end a header early and start another (header injection, CWE-93).
 * The fields the writer derives from the message itself (From, To, Subject,
 * Date, Message-ID, the MIME fields and a few more) are refused here and set
 * through Email instead, so a message never carries two of them.
 *
 * Preconditions: the name is 1 to 76 printable ASCII characters other than
 * a colon (RFC 5322 §2.2); the value is UTF-8 on one line without control
 * characters, at most 900 bytes. A value outside ASCII is written as RFC 2047 encoded words.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Header;
 *
 * $header = new Header('List-Unsubscribe', '<https://example.org/unsubscribe/42>');
 * $email = new Email(new Address('news@example.org'))->withHeader($header->name, $header->value);
 *
 * assert($email->headers[0]->name === 'List-Unsubscribe');
 * ```
 *
 * References: RFC 5322 §2.2 and §3.6; RFC 2047; CWE-93; ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-2.2
 *
 * @api
 */
final readonly class Header
{
    /** The fields the writer owns, in lower case. */
    public const array RESERVED = [
        'bcc', 'cc', 'content-disposition', 'content-id', 'content-transfer-encoding', 'content-type',
        'date', 'from', 'message-id', 'mime-version', 'reply-to', 'return-path', 'sender', 'subject', 'to',
    ];

    /** The longest value, in bytes, so a header line stays under the 998 octets of RFC 5322 §2.1.1. */
    public const int MAX_VALUE = 900;

    /**
     * @throws InvalidMessageException when the name or the value breaks the rules above
     */
    public function __construct(public string $name, public string $value)
    {
        if (preg_match('/\A[\x21-\x39\x3B-\x7E]{1,76}\z/', $name) !== 1) {
            throw InvalidHeaderNameException::malformed();
        }

        if (in_array(strtolower($name), self::RESERVED, true)) {
            throw ReservedHeaderException::named($name);
        }

        if (strlen($value) > self::MAX_VALUE || !Text::isLine($value)) {
            throw InvalidHeaderValueException::forHeader($name);
        }
    }
}
