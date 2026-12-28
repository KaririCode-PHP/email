<?php

declare(strict_types=1);

namespace KaririCode\Email;

use KaririCode\Email\Exception\InvalidAddressException;
use KaririCode\Email\Exception\InvalidDisplayNameException;
use KaririCode\Email\Exception\InvalidMessageException;

/**
 * A mailbox: an address and an optional display name, checked when built,
 * so a message can only carry addresses that RFC 5321 and RFC 5322 accept.
 * The address is ASCII: an internationalised domain goes in its A-label
 * form (xn--…), and a local part in UTF-8 is out of scope (ADR-005). The
 * display name is UTF-8 text without control characters, at most 256
 * bytes; the writer encodes it (RFC 2047).
 *
 * Preconditions: the local part is a dot-atom of at most 64 octets; the
 * domain is one or more DNS labels (letters, digits, inner hyphens, 1–63
 * octets each); the whole is at most 254 octets (RFC 5321 §4.5.3.1 and
 * its errata). Comparison of addresses ignores the case of the domain only.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 *
 * $address = new Address('ana@example.org', 'Ana Souza');
 *
 * assert($address->domain() === 'example.org');
 * assert($address->sameMailbox(new Address('ana@EXAMPLE.ORG')));
 * ```
 *
 * References: RFC 5322 §3.4 and §3.2.3; RFC 5321 §4.1.2 and §4.5.3.1;
 * RFC 5890 (A-labels); ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.4
 *
 * @api
 */
final readonly class Address
{
    private const string PATTERN = '/\A[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\z/';

    private const int MAX_LOCAL_PART = 64;

    private const int MAX_ADDRESS = 254;

    private const int MAX_NAME = 256;

    /**
     * @throws InvalidMessageException when the address or the name breaks the rules above
     */
    public function __construct(public string $address, public ?string $name = null)
    {
        self::checkAddress($address);

        if ($name !== null && (strlen($name) > self::MAX_NAME || !Text::isLine($name))) {
            throw InvalidDisplayNameException::malformed();
        }
    }

    /** The part after the "@", as given. */
    public function domain(): string
    {
        return substr($this->address, (int) strrpos($this->address, '@') + 1);
    }

    /** Whether both name the same mailbox: the local part as written, the domain in any case. */
    public function sameMailbox(self $other): bool
    {
        return $this->key() === $other->key();
    }

    /** The mailbox as a comparable string: the local part as written, the domain in lower case. */
    public function key(): string
    {
        $at = (int) strrpos($this->address, '@');

        return substr($this->address, 0, $at) . '@' . strtolower(substr($this->address, $at + 1));
    }

    private static function checkAddress(string $address): void
    {
        $at = strrpos($address, '@');

        if (
            $at === false
            || $at > self::MAX_LOCAL_PART
            || strlen($address) > self::MAX_ADDRESS
            || preg_match(self::PATTERN, $address) !== 1
        ) {
            throw InvalidAddressException::malformed();
        }
    }
}
