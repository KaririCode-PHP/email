<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A header the message writes from its own fields, such as From or Subject,
 * set as a free header.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3904 (MailCode::ReservedHeader). Its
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
 * use KaririCode\Email\Exception\ReservedHeaderException;
 * use KaririCode\Email\Header;
 *
 * try {
 *     new Header('Subject', 'Hello');
 * } catch (ReservedHeaderException $refused) {
 *     assert($refused->header === 'Subject');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5322#section-3.6
 *
 * @api
 */
final class ReservedHeaderException extends ValidationException implements InvalidMessageException
{
    /** The reserved header. */
    public private(set) string $header = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::ReservedHeader, message: $message);
    }

    public static function named(string $name): self
    {
        $failure = new self('Header ' . self::quote($name) . ' is written from the message itself; set it through Email, not as a header.');
        $failure->header = $name;

        return $failure;
    }
}
