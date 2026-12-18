<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * A TCP connection to the SMTP server that could not be opened.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): family Runtime, code 3940 (MailCode::ConnectFailed). Its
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
 * Example: a host that refuses port 587 throws withError(111).
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073,
 * E-074; ADR-006, ADR-007.
 *
 * @see https://www.php.net/manual/en/function.stream-socket-client.php
 *
 * @api
 */
final class ConnectFailedException extends RuntimeException implements ConnectionFailedException
{
    /** The error number of the socket, 0 when the system gave none. */
    public private(set) int $error = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: MailCode::ConnectFailed, message: $message);
    }

    public static function withError(int $error): self
    {
        $failure = new self("Cannot connect to the SMTP server (error {$error}).");
        $failure->error = $error;

        return $failure;
    }
}
