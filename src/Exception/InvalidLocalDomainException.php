<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A local domain for EHLO that is neither a host name nor an address
 * literal.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3923 (MailCode::InvalidLocalDomain).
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
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Exception\InvalidLocalDomainException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * try {
 *     new SmtpSettings('smtp.example.org', localDomain: 'my host');
 * } catch (InvalidLocalDomainException $refused) {
 *     assert($refused->errorCode === MailCode::InvalidLocalDomain);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.1.1.1
 *
 * @api
 */
final class InvalidLocalDomainException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InvalidLocalDomain, message: $message);
    }

    public static function malformed(): self
    {
        return new self('The local domain sent with EHLO must be a host name or an address literal such as [192.0.2.1].');
    }
}
