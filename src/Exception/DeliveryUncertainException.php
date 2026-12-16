<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;
use Throwable;

/**
 * The message data reached the server, but the server did not confirm it:
 * the connection closed, the reply did not come in time or could not be
 * read. The server may have accepted the message, so sending it again may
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
 *     // the connection drops after ".\r\n" and before the reply
 *     // [MAIL_3970] The server did not confirm the message after its data was sent ...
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
