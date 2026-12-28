<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\ConnectionFailedException;

/**
 * Opens a Connection to the server of the settings, with TLS from the first
 * byte when the settings ask for Encryption::Implicit. SmtpTransport takes
 * one so a test, or an application behind a proxy, can supply its own.
 *
 * Preconditions: the connection returned is open, with the timeout of the
 * settings applied to every read and write.
 *
 * Thread-safety: an implementation states its own; StreamConnector is
 * stateless.
 *
 * Side effects: opens a network connection.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Smtp\Connection;
 * use KaririCode\Email\Core\Smtp\Connector;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\SmtpTransport;
 * use KaririCode\Email\Email;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250 ok',
 *                 '250 ok',
 *                 '250 ok',
 *                 '354 go ahead',
 *                 '250 queued',
 *                 '221 bye',
 *             ];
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
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $transport = new SmtpTransport(SmtpSettings::unencrypted(), connector: $server);
 *
 * assert($transport->send($email)->recipients[0]->address === 'ana@example.net');
 * ```
 *
 * References: RFC 8314 §3.3; ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314#section-3.3
 *
 * @api
 */
interface Connector
{
    /** @throws ConnectionFailedException when the server cannot be reached or TLS fails */
    public function connect(SmtpSettings $settings): Connection;
}
