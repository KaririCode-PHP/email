<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A subject that is not one line of valid UTF-8 without control characters.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3905 (MailCode::InvalidSubject). Its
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
 * use KaririCode\Email\Exception\InvalidSubjectException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * $email = new Email(new Address('shop@example.org'));
 *
 * try {
 *     $email->withSubject("Order 42\r\nBcc: eve@example.org");
 * } catch (InvalidSubjectException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidSubject);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.6.5
 *
 * @api
 */
final class InvalidSubjectException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidSubject, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The subject must be valid UTF-8 on one line, without control characters.');
    }
}
