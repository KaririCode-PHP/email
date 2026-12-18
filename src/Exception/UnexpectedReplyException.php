<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ProtocolException;

/**
 * A reply code that RFC 5321 does not allow after the command.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Protocol, code 3933 (MailCode::UnexpectedReply). Its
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
 * Example: a 354 answer to RCPT throws toCommand('RCPT', 354).
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.3.2
 *
 * @api
 */
final class UnexpectedReplyException extends ProtocolException implements SmtpProtocolException
{
    /** The SMTP command the server answered. */
    public private(set) string $command = '';

    /** The code the server answered with. */
    public private(set) int $replyCode = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::UnexpectedReply, message: $message);
    }

    public static function toCommand(string $command, int $replyCode): self
    {
        $failure = new self("The server answered {$command} with {$replyCode}, which RFC 5321 does not allow there.");
        $failure->command = $command;
        $failure->replyCode = $replyCode;

        return $failure;
    }
}
