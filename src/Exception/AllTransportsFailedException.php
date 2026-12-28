<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;
use Throwable;

/**
 * Every transport of a failover failed with a failure that allows the next
 * one, so the message was not delivered. The last failure is chained, and
 * the count says how many transports were tried.
 *
 * Preconditions: built only through the named constructor.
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
 * use KaririCode\Email\Core\Transport\FailoverTransport;
 * use KaririCode\Email\Email;
 * use KaririCode\Email\Exception\AllTransportsFailedException;
 * use KaririCode\Email\Exception\GreetingRefusedException;
 *
 * $server = new class implements Connector {
 *     public function connect(SmtpSettings $settings): Connection
 *     {
 *         return new class implements Connection {
 *             private array $replies = ['421 4.3.2 Shutting down'];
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
 * $smtp = new SmtpTransport(SmtpSettings::unencrypted(), connector: $server);
 *
 * try {
 *     new FailoverTransport($smtp, $smtp)->send($email);
 * } catch (AllTransportsFailedException $refused) {
 *     assert($refused->attempts === 2);
 *     assert($refused->getPrevious() instanceof GreetingRefusedException);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: kariricode/exception RuntimeException; ADR-004; ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class AllTransportsFailedException extends RuntimeException implements MailException
{
    private function __construct(string $message, public readonly int $attempts, ?Throwable $previous)
    {
        parent::__construct(errorCode: MailCode::AllTransportsFailed, message: $message, previous: $previous);
    }

    public static function after(int $attempts, ?Throwable $last): self
    {
        return new self(message: "All {$attempts} transports failed; the last failure is chained.", attempts: $attempts, previous: $last);
    }
}
