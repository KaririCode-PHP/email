<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A header name outside 1 to 76 printable ASCII characters, or with a
 * colon.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3902 (MailCode::InvalidHeaderName). Its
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
 * use KaririCode\Email\Exception\InvalidHeaderNameException;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Header;
 *
 * try {
 *     new Header('X Trace', 'a1b2');
 * } catch (InvalidHeaderNameException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidHeaderName);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-2.2
 *
 * @api
 */
final class InvalidHeaderNameException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidHeaderName, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A header name must be 1 to 76 printable ASCII characters other than a colon.');
    }
}
