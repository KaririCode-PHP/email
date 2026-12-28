<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\InvalidCredentialsException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\NoCommonMechanismException;
use KaririCode\Email\Text;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * The credentials the SMTP transport authenticates with: a username and
 * either a password or an OAuth 2.0 access token. The secret is kept in a
 * SensitiveParameterValue, so var_dump(), print_r() and var_export() show
 * no trace of it, serialize() refuses it, and no stack trace prints it; it
 * leaves the object only as the base64 responses of an AUTH exchange.
 *
 * Preconditions: the username and the secret are non-empty UTF-8 without
 * control characters (PLAIN separates them with NUL, XOAUTH2 with ^A).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\AuthMechanism;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 *
 * $credentials = SmtpCredentials::password('ana@example.org', 's3cret-password');
 *
 * assert($credentials->mechanisms() === [AuthMechanism::Plain, AuthMechanism::Login]);
 * assert(!str_contains(print_r($credentials, true), 's3cret-password'));
 * ```
 *
 * References: RFC 4616 §2 (PLAIN); RFC 4954; Google, OAuth 2.0 mechanism
 * (XOAUTH2); CWE-532; ADR-003.
 *
 * @see https://developers.google.com/gmail/imap/xoauth2-protocol
 *
 * @api
 */
final readonly class SmtpCredentials
{
    private function __construct(
        public string $username,
        private SensitiveParameterValue $secret,
        private bool $token,
    ) {}

    /**
     * A username and a password, sent with PLAIN or, when the server lacks it, LOGIN.
     *
     * @throws MailConfigurationException when either is empty or holds control characters
     */
    public static function password(string $username, #[SensitiveParameter] string $password): self
    {
        self::check($username, $password);

        return new self(username: $username, secret: new SensitiveParameterValue($password), token: false);
    }

    /**
     * A username and an OAuth 2.0 access token, sent with XOAUTH2.
     *
     * @throws MailConfigurationException when either is empty or holds control characters
     */
    public static function oauth2(string $username, #[SensitiveParameter] string $accessToken): self
    {
        self::check($username, $accessToken);

        return new self(username: $username, secret: new SensitiveParameterValue($accessToken), token: true);
    }

    /**
     * The mechanisms these credentials work with, preferred first.
     *
     * @return non-empty-list<AuthMechanism>
     */
    public function mechanisms(): array
    {
        return $this->token ? [AuthMechanism::XOAuth2] : [AuthMechanism::Plain, AuthMechanism::Login];
    }

    /**
     * The client's responses for a mechanism, base64-encoded, in the order the exchange sends them.
     *
     * @return non-empty-list<string>
     *
     * @throws MailConfigurationException when these credentials do not work with the mechanism
     */
    public function responses(AuthMechanism $mechanism): array
    {
        if (!in_array($mechanism, $this->mechanisms(), true)) {
            throw NoCommonMechanismException::withServer();
        }

        $secret = self::text($this->secret->getValue());

        return match ($mechanism) {
            AuthMechanism::Plain => [base64_encode("\0" . $this->username . "\0" . $secret)],
            AuthMechanism::Login => [base64_encode($this->username), base64_encode($secret)],
            AuthMechanism::XOAuth2 => [base64_encode('user=' . $this->username . "\x01auth=Bearer " . $secret . "\x01\x01")],
        };
    }

    /** The secret as the factory stored it: always a string. */
    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /** @throws MailConfigurationException */
    private static function check(string $username, #[SensitiveParameter] string $secret): void
    {
        if ($username === '' || $secret === '' || !Text::isLine($username) || !Text::isLine($secret)) {
            throw InvalidCredentialsException::malformed();
        }
    }
}
