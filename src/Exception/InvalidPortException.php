<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An SMTP port outside 1 to 65535.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3921 (MailCode::InvalidPort). Its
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
 * use KaririCode\Email\Exception\InvalidPortException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new SmtpSettings('smtp.example.org', 0);
 * } catch (InvalidPortException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidPort);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6335#section-6
 *
 * @api
 */
final class InvalidPortException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidPort, message: $message);
    }

    public static function outOfRange(): self
    {
        return new self('The SMTP port must be from 1 to 65535.');
    }
}
