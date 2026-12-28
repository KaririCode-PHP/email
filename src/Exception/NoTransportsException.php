<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A failover built without transports.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3925 (MailCode::NoTransports). Its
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
 * use KaririCode\Email\Core\Transport\FailoverTransport;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Exception\NoTransportsException;
 *
 * $configured = [];   // no SMTP server in the configuration
 *
 * try {
 *     new FailoverTransport(...$configured);
 * } catch (NoTransportsException $refused) {
 *     assert($refused->errorCode === MailCode::NoTransports);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://github.com/KaririCode-PHP/email#failover
 *
 * @api
 */
final class NoTransportsException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::NoTransports, message: $message);
    }

    public static function inFailover(): self
    {
        return new self('A failover needs at least one transport.');
    }
}
