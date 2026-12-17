<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use KaririCode\Email\Core\Smtp\Connection;
use KaririCode\Email\Core\Smtp\Connector;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use Override;
use Throwable;

/** Hands out one scripted connection, or throws, and remembers the settings it was given. */
final class ScriptedConnector implements Connector
{
    public ?SmtpSettings $settings = null;

    public int $connects = 0;

    public function __construct(private readonly Connection|Throwable $outcome) {}

    #[Override]
    public function connect(SmtpSettings $settings): Connection
    {
        $this->settings = $settings;
        $this->connects++;

        if ($this->outcome instanceof Throwable) {
            throw $this->outcome;
        }

        return $this->outcome;
    }
}
