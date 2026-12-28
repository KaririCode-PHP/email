<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\UnauthenticatedException;

/**
 * The server did not accept the credentials of the settings. The reply
 * is kept for the logs; the username and the secret are not.
 *
 * Preconditions: built only through the named constructor, from the reply
 * that ended the AUTH exchange.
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
 * use KaririCode\Email\Core\Smtp\Encryption;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\SmtpTransport;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\AuthenticationFailedException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250-smtp.example.org',
 *                 '250 AUTH PLAIN',
 *                 '535 5.7.8 Authentication credentials invalid',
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
 * $transport = new SmtpTransport(new SmtpSettings(
 *     '127.0.0.1',
 *     encryption: Encryption::None,
 *     credentials: SmtpCredentials::password('ana', 'wrong'),
 * ), connector: $server);
 *
 * try {
 *     $transport->send($email);
 * } catch (AuthenticationFailedException $refused) {
 *     assert($refused->reply->summary() === '535 5.7.8');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 4954 §6; kariricode/exception UnauthenticatedException;
 * ADR-003; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4954#section-6
 *
 * @api
 */
final class AuthenticationFailedException extends UnauthenticatedException implements MailException
{
    private function __construct(string $message, public readonly SmtpReply $reply)
    {
        parent::__construct(errorCode: MailCode::AuthenticationRejected, message: $message);
    }

    public static function rejected(SmtpReply $reply): self
    {
        return new self('The server refused the credentials (' . $reply->summary() . ').', $reply);
    }
}
