<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\ProtocolException;

/**
 * A multiline reply whose lines carry different codes.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Protocol, code 3932 (MailCode::InconsistentReply). Its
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
 * Example: a reply "250-a" then "251 b" throws codes().
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.2.1
 *
 * @api
 */
final class InconsistentReplyException extends ProtocolException implements SmtpProtocolException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::InconsistentReply, message: $message);
    }

    public static function codes(): self
    {
        return new self('The lines of a multiline reply carry different codes (RFC 5321 §4.2.1).');
    }
}
