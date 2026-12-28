<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\ValidationException;

/**
 * The server answered a command with a permanent failure, a 5xx code: a
 * recipient does not exist, the sender is not allowed, the content is
 * refused. Sending the same message again fails the same way; a changed
 * message or recipient may succeed.
 *
 * Preconditions: built only through the named constructors. A refused
 * recipient is named by its position, never by its address (Specification
 * E-047); the reply is kept for the logs.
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
 * use KaririCode\Email\Exception\DeliveryRejectedException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = [
 *                 '220 ready',
 *                 '250 ok',
 *                 '250 ok',
 *                 '550 5.1.1 User unknown',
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
 * } catch (DeliveryRejectedException $refused) {
 *     assert(str_contains($refused->getMessage(), 'recipient 1 of 1 with 550 5.1.1'));
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 5321 §4.2.1; RFC 3463; kariricode/exception
 * ValidationException; ADR-004; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc3463
 *
 * @api
 */
final class DeliveryRejectedException extends ValidationException implements MailException
{
    private function __construct(string $message, public readonly string $command, public readonly SmtpReply $reply)
    {
        parent::__construct(errorCode: MailCode::Rejected, message: $message);
    }

    public static function byReply(string $command, SmtpReply $reply): self
    {
        return new self(message: "The server rejected {$command} with " . $reply->summary() . '.', command: $command, reply: $reply);
    }

    public static function recipient(int $position, int $count, SmtpReply $reply): self
    {
        return new self(message: "The server rejected recipient {$position} of {$count} with " . $reply->summary() . '.', command: 'RCPT', reply: $reply);
    }
}
