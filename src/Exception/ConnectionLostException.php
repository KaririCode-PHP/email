<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * A connection the server closed.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Runtime, code 3944 (MailCode::ConnectionLost). Its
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
 * Example:
 *
 * ```php
 * use KaririCode\Email\Core\Smtp\SmtpSettings;
 * use KaririCode\Email\Core\Smtp\StreamConnector;
 * use KaririCode\Email\Exception\ConnectionLostException;
 * use KaririCode\Email\Exception\MailCode;
 *
 * $server = stream_socket_server('tcp://127.0.0.1:0');
 * $port = (int) substr((string) strrchr(stream_socket_get_name($server, false), ':'), 1);
 * $connection = new StreamConnector()->connect(SmtpSettings::unencrypted('127.0.0.1', $port));
 * fclose(stream_socket_accept($server));   // the server hangs up without a greeting
 *
 * try {
 *     $connection->readLine();
 * } catch (ConnectionLostException $refused) {
 *     assert($refused->errorCode === MailCode::ConnectionLost);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5321#section-3.8
 *
 * @api
 */
final class ConnectionLostException extends RuntimeException implements ConnectionFailedException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::ConnectionLost, message: $message);
    }

    public static function closedByServer(): self
    {
        return new self('The server closed the connection.');
    }
}
