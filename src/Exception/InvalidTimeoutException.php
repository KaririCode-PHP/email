<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A timeout of 0 seconds or less, or of more than 600.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3922 (MailCode::InvalidTimeout). Its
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
 * use KaririCode\Email\Exception\InvalidTimeoutException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new SmtpSettings('smtp.example.org', timeoutSeconds: 0);
 * } catch (InvalidTimeoutException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidTimeout);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.5.3.2
 *
 * @api
 */
final class InvalidTimeoutException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidTimeout, message: $message);
    }

    public static function outOfRange(): self
    {
        return new self('The timeout must be more than 0 and at most 600 seconds.');
    }
}
