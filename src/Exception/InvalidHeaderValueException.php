<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A header value that is not one line of valid UTF-8 without control
 * characters, or longer than 900 bytes.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3903 (MailCode::InvalidHeaderValue).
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
 * use KaririCode\Email\Exception\InvalidHeaderValueException;
 * use KaririCode\Email\Header;
 *
 * try {
 *     new Header('X-Trace', "a1\r\nBcc: eve@example.org");
 * } catch (InvalidHeaderValueException $refused) {
 *     assert($refused->header === 'X-Trace');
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
final class InvalidHeaderValueException extends ValidationException implements InvalidMessageException
{
    /** The header whose value breaks the rule. */
    public private(set) string $header = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidHeaderValue, message: $message);
    }

    public static function forHeader(string $name): self
    {
        $failure = new self('Header ' . self::quote($name) . ' must be valid UTF-8 on one line, without control characters, at most 900 bytes.');
        $failure->header = $name;

        return $failure;
    }
}
