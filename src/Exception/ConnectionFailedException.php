<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Exception\RuntimeException;
use Throwable;

/**
 * The SMTP session did not reach a state where mail can be sent: the
 * connection failed, TLS failed, the server does not offer STARTTLS though
 * the settings require it, the greeting refused the session, or the server
 * closed the connection before the message data was sent. Nothing was
 * delivered, so another attempt, or another transport, may succeed.
 *
 * Preconditions: built only through the named constructors. Messages never
 * hold the host, the port or a credential (Specification E-047); the
 * operating system's error number is kept.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new SmtpTransport(SmtpSettings::plain('127.0.0.1', 1))->send($email);
 *     // [MAIL_3940] Cannot connect to the SMTP server (error 111).
 *
 * References: RFC 5321 §3.1; RFC 3207; kariricode/exception
 * RuntimeException; ADR-003; ADR-004; ADR-006.
 *
 * @see https://www.rfc-editor.org/rfc/rfc3207
 *
 * @api
 */
final class ConnectionFailedException extends RuntimeException implements MailException
{
    private function __construct(MailCode $code, string $message, public readonly ?SmtpReply $reply = null, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $code, message: $message, previous: $previous);
    }

    public static function connectFailed(int $error): self
    {
        return new self(MailCode::ConnectFailed, "Cannot connect to the SMTP server (error {$error}).");
    }

    public static function tlsFailed(): self
    {
        return new self(MailCode::TlsFailed, 'The TLS handshake with the SMTP server failed: the certificate must be valid for the host and signed by a trusted authority or the CA file.');
    }

    public static function startTlsUnavailable(): self
    {
        return new self(MailCode::StartTlsUnavailable, 'The server does not offer STARTTLS, and the settings require it.');
    }

    public static function greetingRefused(SmtpReply $reply): self
    {
        return new self(code: MailCode::GreetingRefused, message: 'The server refused the session with ' . $reply->summary() . '.', reply: $reply);
    }

    public static function connectionLost(): self
    {
        return new self(MailCode::ConnectionLost, 'The server closed the connection.');
    }
}
