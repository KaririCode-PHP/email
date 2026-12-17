<?php

declare(strict_types=1);

namespace KaririCode\Email\Exception;

use KaririCode\Exception\RuntimeException;
use Throwable;

/**
 * Every transport of a failover failed with a failure that allows the next
 * one, so the message was not delivered. The last failure is chained, and
 * the count says how many transports were tried.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new FailoverTransport($primary, $backup)->send($email);
 *     // [MAIL_3975] All 2 transports failed; the last failure is chained.
 *
 * References: kariricode/exception RuntimeException; ADR-004; ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
final class AllTransportsFailedException extends RuntimeException implements MailException
{
    private function __construct(string $message, public readonly int $attempts, ?Throwable $previous)
    {
        parent::__construct(errorCode: MailCode::AllTransportsFailed, message: $message, previous: $previous);
    }

    public static function after(int $attempts, ?Throwable $last): self
    {
        return new self(message: "All {$attempts} transports failed; the last failure is chained.", attempts: $attempts, previous: $last);
    }
}
