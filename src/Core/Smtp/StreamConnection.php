<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\ConnectionLostException;
use KaririCode\Email\Exception\ReplyTooLongException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\Exception\TlsFailedException;
use Override;

/**
 * A Connection over a PHP stream socket. Reads and writes honour the
 * timeout set on the stream; a read that waits longer, or a write that
 * stalls, ends in SmtpTimeoutException, and a socket closed by either side in
 * ConnectionFailedException. startTls() refuses a server that already sent
 * more than its reply to STARTTLS: text received before the handshake is
 * never read as if it had come over TLS. PHP's own warnings about the socket
 * are kept out of the application's error handler: the exceptions say what
 * failed.
 *
 * Preconditions: built by StreamConnector with a connected stream whose
 * context carries the TLS options of the settings.
 *
 * Thread-safety: belongs to one session; close() is the only change of
 * state, and a second call does nothing.
 *
 * Side effects: network I/O; close() closes the socket.
 *
 * Example:
 *
 *     $connection = new StreamConnector()->connect($settings);   // a StreamConnection
 *
 * References: RFC 5321 §4.5.3.1.5; RFC 3207 §4.2 and §6; PHP manual,
 * stream_socket_enable_crypto; ADR-003.
 *
 * @see https://www.php.net/manual/en/function.stream-socket-enable-crypto.php
 *
 * @internal
 */
final class StreamConnection implements Connection
{
    /** The longest reply line read, CRLF included; RFC 5321 asks for 512, real servers send more. */
    public const int MAX_LINE = 2048;

    private const int CHUNK = 65536;

    private const int CRYPTO = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;

    private bool $closed = false;

    /** @param resource $stream */
    public function __construct(private readonly mixed $stream, private readonly float $timeout) {}

    #[Override]
    public function write(string $data): void
    {
        $this->ensureOpen();
        $length = strlen($data);
        $written = 0;

        while ($written < $length) {
            set_error_handler(static fn(): bool => true);

            try {
                $bytes = fwrite($this->stream, substr($data, $written, self::CHUNK));
            } finally {
                restore_error_handler();
            }

            if ($bytes === false || $bytes === 0) {
                throw $this->failure();
            }

            $written += $bytes;
        }
    }

    #[Override]
    public function readLine(): string
    {
        $this->ensureOpen();
        set_error_handler(static fn(): bool => true);

        try {
            $line = fgets($this->stream, self::MAX_LINE + 1);
        } finally {
            restore_error_handler();
        }

        if ($line === false) {
            throw $this->failure();
        }

        if (!str_ends_with($line, "\n")) {
            throw strlen($line) >= self::MAX_LINE ? ReplyTooLongException::lineTooLong(self::MAX_LINE) : $this->failure();
        }

        return rtrim($line, "\r\n");
    }

    #[Override]
    public function startTls(): void
    {
        $this->ensureOpen();

        // PHP hands out what it buffered before TLS after the handshake too, so nothing may be left.
        if (stream_get_meta_data($this->stream)['unread_bytes'] > 0) {
            throw TlsFailedException::handshake();
        }

        set_error_handler(static fn(): bool => true);

        try {
            $enabled = stream_socket_enable_crypto($this->stream, true, self::CRYPTO);
        } finally {
            restore_error_handler();
        }

        if ($enabled !== true) {
            throw TlsFailedException::handshake();
        }
    }

    #[Override]
    public function close(): void
    {
        if (!$this->closed) {
            $this->closed = true;
            $stream = $this->stream;
            fclose($stream);
        }
    }

    /** @throws ConnectionFailedException when the connection was closed */
    private function ensureOpen(): void
    {
        if ($this->closed) {
            throw ConnectionLostException::closedByServer();
        }
    }

    private function failure(): ConnectionFailedException|SmtpTimeoutException
    {
        return stream_get_meta_data($this->stream)['timed_out']
            ? SmtpTimeoutException::after($this->timeout)
            : ConnectionLostException::closedByServer();
    }
}
