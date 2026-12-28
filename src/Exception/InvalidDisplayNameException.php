<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A display name that is not valid UTF-8 without control characters, or
 * longer than 256 bytes.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3901 (MailCode::InvalidDisplayName).
 * Its private constructor fixes the code; each named constructor states one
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
 * use KaririCode\Email\Exception\InvalidDisplayNameException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new Address('ana@example.org', "Ana\x07");
 * } catch (InvalidDisplayNameException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidDisplayName);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.4
 *
 * @api
 */
final class InvalidDisplayNameException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidDisplayName, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A display name must be valid UTF-8 without control characters, at most 256 bytes.');
    }
}
