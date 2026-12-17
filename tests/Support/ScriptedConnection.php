<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use KaririCode\Email\Core\Smtp\Connection;
use Override;
use Throwable;

/**
 * A server played from a script: each readLine() returns the next line, or
 * throws it when the entry is a Throwable; every write is kept, so a test
 * reads back exactly what the client sent.
 */
final class ScriptedConnection implements Connection
{
    /** @var list<string> */
    public array $written = [];

    public int $tlsStarts = 0;

    public int $closes = 0;

    /**
     * @param list<string|Throwable> $replies
     */
    public function __construct(
        private array $replies,
        private readonly ?Throwable $tlsFailure = null,
        private readonly ?Throwable $writeFailure = null,
    ) {}

    #[Override]
    public function write(string $data): void
    {
        if ($this->writeFailure !== null && str_ends_with($data, ".\r\n") && str_contains($data, "\r\n\r\n")) {
            throw $this->writeFailure;
        }

        $this->written[] = $data;
    }

    #[Override]
    public function readLine(): string
    {
        $next = array_shift($this->replies);

        if ($next === null) {
            throw new \LogicException('The script has no more lines; the client read too far.');
        }

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }

    #[Override]
    public function startTls(): void
    {
        $this->tlsStarts++;

        if ($this->tlsFailure !== null) {
            throw $this->tlsFailure;
        }
    }

    #[Override]
    public function close(): void
    {
        $this->closes++;
    }

    /** The commands sent, one per write, without their CRLF. */
    public function commands(): string
    {
        return implode('|', array_map(static fn(string $line): string => rtrim($line, "\r\n"), $this->written));
    }

    public function remaining(): int
    {
        return count($this->replies);
    }
}
