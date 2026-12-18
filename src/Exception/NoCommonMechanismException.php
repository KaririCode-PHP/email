<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A server that offers none of the SASL mechanisms the credentials support.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3926 (MailCode::NoCommonMechanism).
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
 * Example: a server that offers only CRAM-MD5 to OAuth2 credentials throws
 * withServer().
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4954#section-4
 *
 * @api
 */
final class NoCommonMechanismException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::NoCommonMechanism, message: $message);
    }

    public static function withServer(): self
    {
        return new self('The server offers no authentication mechanism these credentials support.');
    }
}
