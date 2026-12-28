<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A content id that does not read id-left@id-right.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3909 (MailCode::InvalidContentId). Its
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
 * use KaririCode\Email\Exception\InvalidContentIdException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     Attachment::inline('png bytes', 'logo', 'image/png');
 * } catch (InvalidContentIdException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidContentId);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2392
 *
 * @api
 */
final class InvalidContentIdException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidContentId, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A content id must read id-left@id-right, such as logo@example.com (RFC 2392).');
    }
}
