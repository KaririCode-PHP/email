<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\RuntimeException;

/**
 * A server that refused the session in its greeting.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Runtime, code 3943 (MailCode::GreetingRefused). Its
 * private constructor fixes the code; each named constructor states one
 * rule. It implements ConnectionFailedException, so a catch of that name
 * takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message names
 * the rule, never an address, a host, a credential or the text of a
 * reply (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example: a 554 greeting throws withReply($reply).
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.3.1
 *
 * @api
 */
final class GreetingRefusedException extends RuntimeException implements ConnectionFailedException
{
    /** The greeting the server sent. */
    public private(set) ?SmtpReply $reply = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::GreetingRefused, message: $message);
    }

    public static function withReply(SmtpReply $reply): self
    {
        $failure = new self('The server refused the session with ' . $reply->summary() . '.');
        $failure->reply = $reply;

        return $failure;
    }
}
