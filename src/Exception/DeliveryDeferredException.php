<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\RuntimeException;

/**
 * The server answered a command with a transient failure, a 4xx code:
 * the mailbox is busy, the server is short of resources, greylisting asks
 * for another try. The message was not delivered, and the same message
 * may succeed later.
 *
 * Preconditions: built only through the named constructor, from the
 * command and the reply that ended the transaction.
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
 * use KaririCode\Email\Exception\DeliveryDeferredException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250 ok',
 *                 '250 ok',
 *                 '450 4.2.0 Mailbox busy',
 *                 '250 reset',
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
 * try {
 *     $transport->send($email);
 * } catch (DeliveryDeferredException $refused) {
 *     assert($refused->command === 'RCPT');
 *     assert($refused->reply->isTransient());
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 5321 §4.2.1 and §4.5.4; RFC 3463; kariricode/exception
 * RuntimeException; ADR-004; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2.1
 *
 * @api
 */
final class DeliveryDeferredException extends RuntimeException implements MailException
{
    private function __construct(string $message, public readonly string $command, public readonly SmtpReply $reply)
    {
        parent::__construct(errorCode: MailCode::Deferred, message: $message);
    }

    public static function byReply(string $command, SmtpReply $reply): self
    {
        return new self(message: "The server deferred {$command} with " . $reply->summary() . ': try again later.', command: $command, reply: $reply);
    }
}
