<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * An address that does not read local-part@domain within the limits of RFC
 * 5321.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3900 (MailCode::InvalidAddress). Its
 * private constructor fixes the code; each named constructor states one
 * rule. It implements InvalidMessageException, so a catch of that name
 * takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message names
 * the rule, never an address, a host, a credential or the text of a
 * reply (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Exception\InvalidAddressException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new Address('ana@');
 * } catch (InvalidAddressException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidAddress);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.5.3.1
 *
 * @api
 */
final class InvalidAddressException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidAddress, message: $message);
    }

    public static function malformed(): self
    {
        return new self('An address must read local-part@domain: an ASCII local part of dot-separated atoms, at most 64 octets, and a domain of DNS labels of at most 63 octets, 254 octets in all.');
    }
}
