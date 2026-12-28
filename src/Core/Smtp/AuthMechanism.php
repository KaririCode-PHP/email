<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

/**
 * A SASL mechanism the SMTP transport can authenticate with, named as the
 * EHLO reply lists it. PLAIN and LOGIN send a password, which is why the
 * settings allow them only over TLS or to a loopback host; XOAUTH2 sends an
 * OAuth 2.0 access token, as Google and Microsoft ask of their submission
 * servers.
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
 * use KaririCode\Email\Core\Smtp\AuthMechanism;
 * use KaririCode\Email\Core\Smtp\SmtpCredentials;
 *
 * $credentials = SmtpCredentials::oauth2('ana@example.org', 'ya29.access-token');
 *
 * assert($credentials->mechanisms() === [AuthMechanism::XOAuth2]);
 * assert(AuthMechanism::XOAuth2->value === 'XOAUTH2');
 * ```
 *
 * References: RFC 4954 (SMTP AUTH); RFC 4616 (PLAIN); RFC 7628 (OAuth
 * bearer in SASL); ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4954
 *
 * @api
 */
enum AuthMechanism: string
{
    case Plain = 'PLAIN';
    case Login = 'LOGIN';
    case XOAuth2 = 'XOAUTH2';
}
