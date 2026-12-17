<?php

declare(strict_types=1);

namespace KaririCode\Email\Core\Mime;

use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;

/**
 * The clock the writer reads the Date header from when the application
 * gives none: the system time, in the default time zone of PHP.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: reads the system clock.
 *
 * Example:
 *
 *     new SystemClock()->now();   // the current time
 *
 * References: PSR-20 (ClockInterface); RFC 5322 §3.6.1; ADR-002.
 *
 * @see https://www.php-fig.org/psr/psr-20/
 *
 * @internal
 */
final readonly class SystemClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
