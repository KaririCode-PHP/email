<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * An SMTP host that is neither a host name nor an IP address.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3920 (MailCode::InvalidHost). Its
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
 * use KaririCode\Email\Exception\InvalidHostException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new SmtpSettings('smtp example.org');
 * } catch (InvalidHostException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidHost);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc1123#section-2.1
 *
 * @api
 */
final class InvalidHostException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidHost, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The SMTP host must be a host name or an IP address.');
    }
}
