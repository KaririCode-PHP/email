<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A message without a text or an HTML body.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Validation, code 3912 (MailCode::NoBody). Its private
 * constructor fixes the code; each named constructor states one rule. It
 * implements InvalidMessageException, so a catch of that name takes it with
 * the other failures of its block.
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
 * use KaririCode\Email\Core\Mime\MimeWriter;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Exception\NoBodyException;
 *
 * $email = new Email(new Address('shop@example.org'), to: [new Address('ana@example.net')]);
 *
 * try {
 *     new MimeWriter()->write($email);
 * } catch (NoBodyException $refused) {
 *     assert($refused->errorCode === MailCode::NoBody);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc2045
 *
 * @api
 */
final class NoBodyException extends ValidationException implements InvalidMessageException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::NoBody, message: $message);
    }

    public static function inMessage(): self
    {
        return new self('The message needs a text or an HTML body.');
    }
}
