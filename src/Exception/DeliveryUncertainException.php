<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;
use Throwable;

/**
 * The message data reached the server, but the server did not confirm it:
 * the connection closed, or the reply did not come in time, could not be
 * read or neither accepts nor refuses the message. The server may have accepted the message, so sending it again may
 * deliver it twice; a failover does not try another transport.
 *
 * Preconditions: built only through the named constructor, which chains
 * the failure that cut the exchange.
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
 * use KaririCode\Email\Exception\DeliveryUncertainException;
 * use KaririCode\Email\Exception\MalformedReplyException;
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
 *                 'garbled',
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
 * } catch (DeliveryUncertainException $refused) {
 *     // the data was sent: sending it again may deliver it twice
 *     assert($refused->getPrevious() instanceof MalformedReplyException);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 5321 §4.1.1.4 and §6.1; kariricode/exception
 * RuntimeException; ADR-004; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-6.1
 *
 * @api
 */
final class DeliveryUncertainException extends RuntimeException implements MailException
{
    private function __construct(string $message, Throwable $previous)
    {
        parent::__construct(errorCode: MailCode::Uncertain, message: $message, previous: $previous);
    }

    public static function afterData(Throwable $previous): self
    {
        return new self('The server did not confirm the message after its data was sent; it may have been delivered, so do not send it again without checking.', $previous);
    }
}
