<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ProtocolException;

/**
 * A reply with more lines, or a line longer, than the client accepts.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Protocol, code 3931 (MailCode::ReplyTooLong). Its
 * private constructor fixes the code; each named constructor states one
 * rule. It implements SmtpProtocolException, so a catch of that name takes
 * it with the other failures of its block.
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
 * use KaririCode\Email\Exception\ReplyTooLongException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             public function write(string $data): void {}
 *             public function readLine(): string
 *             {
 *                 return '220-welcome';   // the greeting never ends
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
 * } catch (ReplyTooLongException $refused) {
 *     assert($refused->limit === 100);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.5.3.1.5
 *
 * @api
 */
final class ReplyTooLongException extends ProtocolException implements SmtpProtocolException
{
    /** The most lines, or the most bytes in a line, the client accepts. */
    public private(set) int $limit = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::ReplyTooLong, message: $message);
    }

    public static function tooManyLines(int $limit): self
    {
        $failure = new self("The server sent a reply of more than {$limit} lines.");
        $failure->limit = $limit;

        return $failure;
    }

    public static function lineTooLong(int $limit): self
    {
        $failure = new self("The server sent a reply line longer than {$limit} bytes.");
        $failure->limit = $limit;

        return $failure;
    }
}
