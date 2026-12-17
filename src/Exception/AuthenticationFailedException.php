<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\UnauthenticatedException;

/**
 * The server did not accept the credentials of the settings. The reply
 * is kept for the logs; the username and the secret are not.
 *
 * Preconditions: built only through the named constructor, from the reply
 * that ended the AUTH exchange.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     // the server answers AUTH with "535 5.7.8 Authentication credentials invalid"
 *     // [MAIL_3950] The server refused the credentials (535 5.7.8).
 *
 * References: RFC 4954 §6; kariricode/exception UnauthenticatedException;
 * ADR-003; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4954#section-6
 *
 * @api
 */
final class AuthenticationFailedException extends UnauthenticatedException implements MailException
{
    private function __construct(string $message, public readonly SmtpReply $reply)
    {
        parent::__construct(errorCode: MailCode::AuthenticationRejected, message: $message);
    }

    public static function rejected(SmtpReply $reply): self
    {
        return new self('The server refused the credentials (' . $reply->summary() . ').', $reply);
    }
}
