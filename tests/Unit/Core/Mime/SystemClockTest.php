<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Mime;

use KaririCode\Email\Core\Mime\SystemClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SystemClock::class)]
final class SystemClockTest extends TestCase
{
    #[Test]
    public function nowIsTheCurrentTime(): void
    {
        $before = microtime(true);
        $now = new SystemClock()->now();
        $after = microtime(true);

        self::assertGreaterThanOrEqual((int) $before, $now->getTimestamp());
        self::assertLessThanOrEqual((int) ceil($after), $now->getTimestamp());
    }
}
