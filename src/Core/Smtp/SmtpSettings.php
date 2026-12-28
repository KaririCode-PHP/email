<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\InvalidCaFileException;
use KaririCode\Email\Exception\InvalidHostException;
use KaririCode\Email\Exception\InvalidLocalDomainException;
use KaririCode\Email\Exception\InvalidPortException;
use KaririCode\Email\Exception\InvalidTimeoutException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\PlaintextAuthenticationException;
use KaririCode\Email\Text;

/**
 * Where and how the SMTP transport connects: the host and port, the
 * encryption, the credentials, the timeout of every read and write, the
 * name the client gives in EHLO and, for a private certificate authority,
 * a CA file. TLS always verifies the server's certificate against the
 * host; there is no switch to turn that off, and credentials are refused
 * on a connection that would carry them in clear text to another machine.
 *
 * Preconditions: the host is a DNS name or an IP address; the port is
 * 1–65535; the timeout is more than 0 and at most 600 seconds; the local
 * domain is a DNS name or an address literal ([192.0.2.1], [IPv6:…]);
 * credentials need Encryption::StartTls or Encryption::Implicit unless the
 * host is localhost, 127.0.0.0/8 or ::1.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\Encryption;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 *
 * $credentials = SmtpCredentials::password('ana', 's3cret');
 * $settings = SmtpSettings::submission('smtp.example.org', $credentials);
 * $catcher = SmtpSettings::unencrypted('127.0.0.1', 1025);   // such as Mailpit
 *
 * assert($settings->authority() === 'smtp.example.org:587');
 * assert($settings->encryption === Encryption::StartTls);
 * assert($catcher->isLoopback());
 * ```
 *
 * References: RFC 6409 §3.1 (port 587); RFC 8314 §3.3 (port 465); RFC 5321
 * §4.1.1.1 (EHLO) and §4.1.3 (address literals); RFC 7817 (certificate
 * checks for email); ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc7817
 *
 * @api
 */
final readonly class SmtpSettings
{
    private const string HOST_NAME = '/\A(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\z/';

    private const float MAX_TIMEOUT = 600.0;

    /**
     * @throws MailConfigurationException when a setting breaks the rules above
     */
    public function __construct(
        public string $host,
        public int $port = 587,
        public Encryption $encryption = Encryption::StartTls,
        public ?SmtpCredentials $credentials = null,
        public float $timeoutSeconds = 30.0,
        public string $localDomain = 'localhost',
        public ?string $caFile = null,
    ) {
        if (!self::isHost($host)) {
            throw InvalidHostException::malformed();
        }

        if ($port < 1 || $port > 65535) {
            throw InvalidPortException::outOfRange();
        }

        if (!($timeoutSeconds > 0.0 && $timeoutSeconds <= self::MAX_TIMEOUT)) {
            throw InvalidTimeoutException::outOfRange();
        }

        self::checkRest($this);
    }

    /** Message submission on port 587, upgraded with STARTTLS before the credentials are sent. */
    public static function submission(string $host, SmtpCredentials $credentials, int $port = 587): self
    {
        return new self(host: $host, port: $port, encryption: Encryption::StartTls, credentials: $credentials);
    }

    /** Message submission on port 465, with TLS from the first byte. */
    public static function implicitTls(string $host, SmtpCredentials $credentials, int $port = 465): self
    {
        return new self(host: $host, port: $port, encryption: Encryption::Implicit, credentials: $credentials);
    }

    /** A server without TLS and without credentials, such as a local relay or a test catcher. */
    public static function unencrypted(string $host = '127.0.0.1', int $port = 25): self
    {
        return new self(host: $host, port: $port, encryption: Encryption::None);
    }

    /** Whether the host is this machine: localhost, 127.0.0.0/8 or ::1. */
    public function isLoopback(): bool
    {
        return strtolower($this->host) === 'localhost'
            || $this->host === '::1'
            || preg_match('/\A127(?:\.\d{1,3}){3}\z/', $this->host) === 1;
    }

    /** The host and port as a stream address: an IPv6 host goes in brackets. */
    public function authority(): string
    {
        return (str_contains($this->host, ':') ? '[' . $this->host . ']' : $this->host) . ':' . $this->port;
    }

    /** @throws MailConfigurationException */
    private static function checkRest(self $settings): void
    {
        if (!self::isLocalDomain($settings->localDomain)) {
            throw InvalidLocalDomainException::malformed();
        }

        if ($settings->credentials !== null && $settings->encryption === Encryption::None && !$settings->isLoopback()) {
            throw PlaintextAuthenticationException::withoutTls();
        }

        if ($settings->caFile !== null && ($settings->caFile === '' || !Text::isLine($settings->caFile))) {
            throw InvalidCaFileException::malformed();
        }
    }

    private static function isHost(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_IP) !== false
            || (strlen($host) <= 253 && preg_match(self::HOST_NAME, $host) === 1);
    }

    private static function isLocalDomain(string $domain): bool
    {
        if (preg_match('/\A\[(?:IPv6:)?([0-9A-Fa-f:.]+)\]\z/', $domain, $literal) === 1) {
            return filter_var($literal[1], FILTER_VALIDATE_IP) !== false;
        }

        return strlen($domain) <= 253 && preg_match(self::HOST_NAME, $domain) === 1;
    }
}
