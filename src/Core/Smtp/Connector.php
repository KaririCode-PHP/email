<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Smtp;

use KaririCode\Email\Exception\ConnectionFailedException;

/**
 * Opens a Connection to the server of the settings, with TLS from the first
 * byte when the settings ask for Encryption::Implicit. SmtpTransport takes
 * one so a test, or an application behind a proxy, can supply its own.
 *
 * Preconditions: the connection returned is open, with the timeout of the
 * settings applied to every read and write.
 *
 * Thread-safety: an implementation states its own; StreamConnector is
 * stateless.
 *
 * Side effects: opens a network connection.
 *
 * Example:
 *
 *     new SmtpTransport($settings, connector: new StreamConnector());
 *
 * References: RFC 8314 §3.3; ADR-003.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8314#section-3.3
 *
 * @api
 */
interface Connector
{
    /** @throws ConnectionFailedException when the server cannot be reached or TLS fails */
    public function connect(SmtpSettings $settings): Connection;
}
