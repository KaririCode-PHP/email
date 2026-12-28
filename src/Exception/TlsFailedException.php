<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * A TLS handshake with the SMTP server that failed, or that was not started
 * because the server had sent plain text ahead of it.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Runtime, code 3941 (MailCode::TlsFailed). Its private
 * constructor fixes the code; each named constructor states one rule. It
 * implements ConnectionFailedException, so a catch of that name takes it
 * with the other failures of its block.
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
 * use KaririCode\Email\Address;
 * use KaririCode\Email\Core\Smtp\Connection;
 * use KaririCode\Email\Core\Smtp\Connector;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\SmtpTransport;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\MailCode;
 * use KaririCode\Email\Exception\TlsFailedException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250-smtp.example.org',
 *                 '250 STARTTLS',
 *                 '220 go ahead',
 *             ];
 *             public function write(string $data): void {}
 *             public function readLine(): string
 *             {
 *                 return (string) array_shift($this->replies);
 *             }
 *             public function startTls(): void
 *             {
 *                 throw TlsFailedException::handshake();
 *             }
 *             public function close(): void {}
 *         };
 *     }
 * };
 *
 * $email = new Email(new Address('shop@example.org'), 'Your order 42', text: 'It has shipped.')
 *     ->withTo(new Address('ana@example.net'));
 * $transport = new SmtpTransport(new SmtpSettings('smtp.example.org'), connector: $server);
 *
 * try {
 *     $transport->send($email);
 * } catch (TlsFailedException $refused) {
 *     assert($refused->errorCode === MailCode::TlsFailed);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314
 *
 * @api
 */
final class TlsFailedException extends RuntimeException implements ConnectionFailedException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::TlsFailed, message: $message);
    }

    public static function handshake(): self
    {
        return new self('The TLS handshake with the SMTP server failed: the certificate must be valid for the host and signed by a trusted authority or the CA file.');
    }
}
