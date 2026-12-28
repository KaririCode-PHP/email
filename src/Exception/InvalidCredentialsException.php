<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A username or a secret that is empty or holds control characters.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3928 (MailCode::InvalidCredentials).
 * Its private constructor fixes the code; each named constructor states one
 * rule. It implements MailConfigurationException, so a catch of that name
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
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 * use KaririCode\Email\Exception\InvalidCredentialsException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     SmtpCredentials::password('', 's3cret');
 * } catch (InvalidCredentialsException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidCredentials);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4954#section-4
 *
 * @api
 */
final class InvalidCredentialsException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidCredentials, message: $message);
    }

    public static function malformed(): self
    {
        return new self('A username and a secret must be non-empty and free of control characters.');
    }
}
