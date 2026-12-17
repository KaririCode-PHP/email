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
 *     // the server answers RCPT with "450 4.2.0 Mailbox busy"
 *     // [MAIL_3960] The server deferred RCPT with 450 4.2.0: try again later.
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
