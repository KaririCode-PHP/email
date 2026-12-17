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
 *     // the server answers the second RCPT with "550 5.1.1 User unknown"
 *     // [MAIL_3965] The server rejected recipient 2 of 3 with 550 5.1.1.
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
