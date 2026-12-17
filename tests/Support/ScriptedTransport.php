<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use KaririCode\Email\Core\Transport\Transport;
use KaririCode\Email\Email;
use KaririCode\Email\SentMessage;
use Override;
use Throwable;

/** A transport that returns a fixed result or throws, and counts its sends. */
final class ScriptedTransport implements Transport
{
    public int $sends = 0;

    public function __construct(private readonly SentMessage|Throwable $outcome) {}

    #[Override]
    public function send(Email $email): SentMessage
    {
        $this->sends++;

        if ($this->outcome instanceof Throwable) {
            throw $this->outcome;
        }

        return $this->outcome;
    }
}
