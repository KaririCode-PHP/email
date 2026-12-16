<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ProtocolException;

/**
 * A reply that breaks the grammar of RFC 5321: a line without a three-digit
 * code, a reply longer than the client accepts, a multiline reply whose
 * lines disagree, or a code the protocol does not allow after the command.
 * The server or something between it and the client is broken; another
 * server may work.
 *
 * Preconditions: built only through the named constructors. Messages name
 * the rule and at most the reply code, never the text of the reply.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     // the server answers "hello" to the greeting
 *     // [MAIL_3930] The server sent a reply line that is not ...
 *
 * References: RFC 5321 §4.2 and §4.3; kariricode/exception
 * ProtocolException; ADR-003; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2
 *
 * @api
 */
final class SmtpProtocolException extends ProtocolException implements MailException
{
    private function __construct(MailCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function malformedReply(): self
    {
        return new self(MailCode::MalformedReply, 'The server sent a reply line that is not a code from 200 to 599 followed by a space, a hyphen or the end of the line (RFC 5321 §4.2).');
    }

    public static function tooManyLines(int $limit): self
    {
        return new self(MailCode::ReplyTooLong, "The server sent a reply of more than {$limit} lines.");
    }

    public static function lineTooLong(int $limit): self
    {
        return new self(MailCode::ReplyTooLong, "The server sent a reply line longer than {$limit} bytes.");
    }

    public static function inconsistentReply(): self
    {
        return new self(MailCode::InconsistentReply, 'The lines of a multiline reply carry different codes (RFC 5321 §4.2.1).');
    }

    public static function unexpectedReply(string $command, int $code): self
    {
        return new self(MailCode::UnexpectedReply, "The server answered {$command} with {$code}, which RFC 5321 does not allow there.");
    }
}
