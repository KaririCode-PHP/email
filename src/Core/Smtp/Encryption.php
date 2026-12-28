<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

/**
 * How the SMTP connection is protected. StartTls opens in clear text and
 * must upgrade before anything else is said (port 587); Implicit speaks
 * TLS from the first byte (port 465, which RFC 8314 recommends for
 * submission); None never encrypts and is for a server on the same host,
 * such as a local relay or a test catcher.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum case is immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\Encryption;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 *
 * $credentials = SmtpCredentials::password('ana', 's3cret');
 * $settings = new SmtpSettings('smtp.example.org', 465, Encryption::Implicit, $credentials);
 *
 * assert($settings->encryption === Encryption::Implicit);
 * ```
 *
 * References: RFC 3207 (STARTTLS); RFC 8314 §3.3 (implicit TLS for
 * submission); ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314#section-3.3
 *
 * @api
 */
enum Encryption
{
    case StartTls;
    case Implicit;
    case None;
}
