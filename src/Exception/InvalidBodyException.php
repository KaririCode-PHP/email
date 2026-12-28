<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A text or HTML body that is not valid UTF-8.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3906 (MailCode::InvalidBody). Its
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
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\InvalidBodyException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42');
 *
 * try {
 *     $email->withText("\xff");   // not UTF-8
 * } catch (InvalidBodyException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidBody);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc3629
 *
 * @api
 */
final class InvalidBodyException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidBody, message: $message);
    }

    public static function textNotUtf8(): self
    {
        return new self('The text body must be valid UTF-8.');
    }

    public static function htmlNotUtf8(): self
    {
        return new self('The HTML body must be valid UTF-8.');
    }
}
