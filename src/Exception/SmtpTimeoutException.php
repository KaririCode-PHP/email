<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\DeadlineExceededException;

/**
 * The SMTP server did not answer within the timeout of the settings while
 * the session was opening or before the message data was sent, so nothing
 * was delivered. A timeout after the data is a DeliveryUncertainException.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     // a server that accepts the connection and never greets
 *     // [MAIL_3955] The SMTP server did not answer within 30 seconds.
 *
 * References: RFC 5321 §4.5.3.2; kariricode/exception
 * DeadlineExceededException; ADR-004; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-4.5.3.2
 *
 * @api
 */
final class SmtpTimeoutException extends DeadlineExceededException implements MailException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::TimedOut, message: $message);
    }

    public static function after(float $seconds): self
    {
        return new self('The SMTP server did not answer within ' . rtrim(rtrim(sprintf('%.3F', $seconds), '0'), '.') . ' seconds.');
    }
}
