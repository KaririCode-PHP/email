<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;

/**
 * An open, ordered byte channel to an SMTP server: the seam between the
 * SMTP dialog and the socket. StreamConnector returns one over PHP
 * streams; an application implements it only to reach a server through
 * something else, such as a proxy.
 *
 * Preconditions: write() sends every byte or throws; readLine() returns one
 * line without its CRLF or throws; startTls() verifies the server's
 * certificate for the host of the settings, and throws when the server sent
 * anything after its reply to STARTTLS (RFC 3207 §6); close() may be called
 * twice.
 *
 * Thread-safety: a connection belongs to one session at a time.
 *
 * Side effects: network I/O.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\Connection;
 * use KaririCode\Email\Core\Smtp\Connector;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = ['220 smtp.example.org ESMTP'];
 *             public function write(string $data): void {}
 *             public function readLine(): string
 *             {
 *                 return (string) array_shift($this->replies);
 *             }
 *             public function startTls(): void {}
 *             public function close(): void {}
 *         };
 *     }
 * };
 *
 * $connection = $server->connect(SmtpSettings::unencrypted());
 * assert($connection->readLine() === '220 smtp.example.org ESMTP');
 * $connection->close();
 * ```
 *
 * References: RFC 5321 §2.3.8 (lines) and §4.5.3.1.5 (reply length);
 * RFC 3207; ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-2.3.8
 *
 * @api
 */
interface Connection
{
    /** @throws ConnectionFailedException|SmtpTimeoutException */
    public function write(string $data): void;

    /** @throws ConnectionFailedException|SmtpTimeoutException|SmtpProtocolException */
    public function readLine(): string;

    /** @throws ConnectionFailedException when the handshake or the certificate check fails, or plain text is left unread before it */
    public function startTls(): void;

    public function close(): void;
}
