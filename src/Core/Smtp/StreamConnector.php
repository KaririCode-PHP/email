<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\ConnectFailedException;
use KaririCode\Email\Exception\TlsFailedException;
use Override;

/**
 * Opens SMTP connections with PHP stream sockets. TLS, at connect time for
 * Encryption::Implicit or after STARTTLS, requires TLS 1.2 or later and a
 * certificate valid for the host of the settings, signed by the system's
 * trust store or by the CA file of the settings; self-signed certificates
 * are refused.
 *
 * Preconditions: ext-openssl is loaded for any encryption but None.
 *
 * Thread-safety: stateless; each call opens its own connection.
 *
 * Side effects: opens a network connection, resolving the host by DNS.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\StreamConnector;
 *
 * $server = stream_socket_server('tcp://127.0.0.1:0');   // stands in for the SMTP server
 * $port = (int) substr((string) strrchr(stream_socket_get_name($server, false), ':'), 1);
 *
 * $connection = new StreamConnector()->connect(SmtpSettings::unencrypted('127.0.0.1', $port));
 * $peer = stream_socket_accept($server);
 * fwrite($peer, "220 smtp.example.org ESMTP\r\n");
 *
 * assert($connection->readLine() === '220 smtp.example.org ESMTP');
 * $connection->close();
 * ```
 *
 * References: RFC 7817 §3; RFC 8996 (TLS 1.0 and 1.1 retired); PHP manual,
 * SSL context options; ADR-003.
 *
 * @see https://www.php.net/manual/en/context.ssl.php
 *
 * @api
 */
final readonly class StreamConnector implements Connector
{
    #[Override]
    public function connect(SmtpSettings $settings): Connection
    {
        $context = stream_context_create(['ssl' => self::tls($settings)]);
        $address = ($settings->encryption === Encryption::Implicit ? 'tls://' : 'tcp://') . $settings->authority();
        $warning = '';
        set_error_handler(static function (int $level, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });

        try {
            $stream = stream_socket_client($address, $error, $text, $settings->timeoutSeconds, STREAM_CLIENT_CONNECT, $context);
        } finally {
            restore_error_handler();
        }

        if ($stream === false) {
            throw preg_match('/SSL|TLS|certificate|crypto/i', $warning . ' ' . $text) === 1
                ? TlsFailedException::handshake()
                : ConnectFailedException::withError($error > 0 ? $error : 0);
        }

        stream_set_timeout($stream, (int) $settings->timeoutSeconds, (int) round(fmod($settings->timeoutSeconds, 1.0) * 1_000_000.0));

        return new StreamConnection($stream, $settings->timeoutSeconds);
    }

    /** @return array<string, bool|int|string> */
    private static function tls(SmtpSettings $settings): array
    {
        $options = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $settings->host,
            'SNI_enabled' => true,
            'disable_compression' => true,
            'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
        ];

        if ($settings->caFile !== null) {
            $options['cafile'] = $settings->caFile;
        }

        return $options;
    }
}
