<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ProtocolException;

/**
 * A reply line that is not a code from 200 to 599 followed by a space, a
 * hyphen or the end of the line.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Protocol, code 3930 (MailCode::MalformedReply). Its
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
 * Example: a server that answers "hello" to the greeting makes the session
 * throw line().
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2
 *
 * @api
 */
final class MalformedReplyException extends ProtocolException implements SmtpProtocolException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::MalformedReply, message: $message);
    }

    public static function line(): self
    {
        return new self('The server sent a reply line that is not a code from 200 to 599 followed by a space, a hyphen or the end of the line (RFC 5321 §4.2).');
    }
}
