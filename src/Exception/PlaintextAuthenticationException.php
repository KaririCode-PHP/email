<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * Credentials that would cross the network in clear text: no TLS and a host
 * that is not loopback.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Configuration, code 3924
 * (MailCode::PlaintextAuthentication). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * MailConfigurationException, so a catch of that name takes it with the
 * other failures of its block.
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
 * use KaririCode\Email\Core\Smtp\Encryption;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Exception\PlaintextAuthenticationException;
 *
 * $credentials = SmtpCredentials::password('ana', 's3cret');
 *
 * try {
 *     new SmtpSettings('smtp.example.org', 25, Encryption::None, $credentials);
 * } catch (PlaintextAuthenticationException $refused) {
 *     assert($refused->errorCode === MailCode::PlaintextAuthentication);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314#section-3
 *
 * @api
 */
final class PlaintextAuthenticationException extends ConfigurationException implements MailConfigurationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::PlaintextAuthentication, message: $message);
    }

    public static function withoutTls(): self
    {
        return new self('Credentials go only over TLS: use Encryption::StartTls or Encryption::Implicit, or a loopback host.');
    }
}
