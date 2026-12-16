<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * Settings that cannot work: an SMTP host, port, timeout or local domain
 * out of range, credentials that would cross the network in clear text,
 * a failover without transports, a server that supports none of the
 * credentials' mechanisms. Raised when the settings are built, or at the
 * first exchange that proves them wrong; retrying the same settings fails
 * the same way.
 *
 * Preconditions: built only through the named constructors. Messages name
 * the setting, never a host, a username or a secret (Specification E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new SmtpSettings('smtp.example.com', 25, Encryption::None, SmtpCredentials::password('ana', 's3cret'));
 *     // [MAIL_3924] Credentials go only over TLS: ...
 *
 * References: RFC 8314 §3; RFC 4954 §4; kariricode/exception
 * ConfigurationException; ADR-003; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314
 *
 * @api
 */
final class MailConfigurationException extends ConfigurationException implements MailException
{
    private function __construct(MailCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidHost(): self
    {
        return new self(MailCode::InvalidHost, 'The SMTP host must be a host name or an IP address.');
    }

    public static function invalidPort(): self
    {
        return new self(MailCode::InvalidPort, 'The SMTP port must be from 1 to 65535.');
    }

    public static function invalidTimeout(): self
    {
        return new self(MailCode::InvalidTimeout, 'The timeout must be more than 0 and at most 600 seconds.');
    }

    public static function invalidLocalDomain(): self
    {
        return new self(MailCode::InvalidLocalDomain, 'The local domain sent with EHLO must be a host name or an address literal such as [192.0.2.1].');
    }

    public static function plaintextAuthentication(): self
    {
        return new self(MailCode::PlaintextAuthentication, 'Credentials go only over TLS: use Encryption::StartTls or Encryption::Implicit, or a loopback host.');
    }

    public static function noTransports(): self
    {
        return new self(MailCode::NoTransports, 'A failover needs at least one transport.');
    }

    public static function noCommonMechanism(): self
    {
        return new self(MailCode::NoCommonMechanism, 'The server offers no authentication mechanism these credentials support.');
    }

    public static function invalidLimit(int $minimum): self
    {
        return new self(MailCode::InvalidLimit, "The message size limit must be at least {$minimum} bytes.");
    }

    public static function invalidCredentials(): self
    {
        return new self(MailCode::InvalidCredentials, 'A username and a secret must be non-empty and free of control characters.');
    }

    public static function invalidCaFile(): self
    {
        return new self(MailCode::InvalidCaFile, 'The CA file must be a non-empty path without control characters.');
    }
}
