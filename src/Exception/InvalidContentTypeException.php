<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A content type that does not read type/subtype without parameters.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3908 (MailCode::InvalidContentType).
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
 * use KaririCode\Email\Attachment;
 * use KaririCode\Email\Exception\InvalidContentTypeException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     Attachment::file('%PDF-1.7', 'invoice.pdf', 'pdf');
 * } catch (InvalidContentTypeException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidContentType);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2045#section-5.1
 *
 * @api
 */
final class InvalidContentTypeException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidContentType, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A content type must read type/subtype, such as application/pdf, without parameters.');
    }
}
