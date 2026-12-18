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
 * Example: a reply of 1,000 lines throws tooManyLines(100). a reply line of
 * 4,096 bytes throws lineTooLong(1000).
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
