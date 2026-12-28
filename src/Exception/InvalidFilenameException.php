<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * An attachment filename outside 1 to 255 bytes of UTF-8, with control
 * characters, slashes or backslashes, or "." or "..".
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3907 (MailCode::InvalidFilename). Its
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
 * use KaririCode\Email\Attachment;
 * use KaririCode\Email\Exception\InvalidFilenameException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     Attachment::file('secret', '../etc/passwd', 'text/plain');
 * } catch (InvalidFilenameException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidFilename);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2183#section-2.3
 *
 * @api
 */
final class InvalidFilenameException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidFilename, message: $message);
    }

    public static function malformed(): self
    {
        return new self('An attachment filename must be 1 to 255 bytes of UTF-8, without control characters, slashes or backslashes, and not "." or "..".');
    }
}
