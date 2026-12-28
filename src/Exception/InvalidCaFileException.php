<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A CA file path that is empty or holds control characters.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3929 (MailCode::InvalidCaFile). Its
 * private constructor fixes the code; each named constructor states one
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
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Exception\InvalidCaFileException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new SmtpSettings('smtp.example.org', caFile: '');
 * } catch (InvalidCaFileException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidCaFile);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.php.net/manual/en/context.ssl.php
 *
 * @api
 */
final class InvalidCaFileException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidCaFile, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The CA file must be a non-empty path without control characters.');
    }
}
