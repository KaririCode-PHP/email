<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

use RuntimeException;

/** FakeSmtpServer in a child process: its port, then what it received. */
final class SmtpServerProcess
{
    /** @var resource|null */
    private mixed $process;

    /** @param resource $process */
    private function __construct(mixed $process, public readonly int $port, private readonly string $transcript)
    {
        $this->process = $process;
    }

    public static function start(string $mode, ?TestCertificate $certificate = null): self
    {
        $transcript = (string) tempnam(sys_get_temp_dir(), 'smtp-transcript-');
        $command = [PHP_BINARY, __DIR__ . '/smtp-server.php', $mode, $transcript];

        if ($certificate !== null) {
            array_push($command, $certificate->certificateFile, $certificate->keyFile);
        }

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);

        if ($process === false) {
            throw new RuntimeException('Cannot start the test SMTP server.');
        }

        $port = (int) fgets($pipes[1]);
        fclose($pipes[1]);

        if ($port === 0) {
            throw new RuntimeException('The test SMTP server did not report its port.');
        }

        return new self($process, $port, $transcript);
    }

    /**
     * Waits for the server to finish and returns what it received.
     *
     * @return array{commands: list<string>, data: string, tls: bool}
     */
    public function transcript(): array
    {
        $this->wait();
        $decoded = json_decode((string) file_get_contents($this->transcript), true, 8, JSON_THROW_ON_ERROR);

        if (!is_array($decoded) || !is_array($decoded['commands'] ?? null) || !is_string($decoded['data'] ?? null) || !is_bool($decoded['tls'] ?? null)) {
            throw new RuntimeException('The test SMTP server wrote no transcript.');
        }

        return [
            'commands' => array_values(array_map(static fn(mixed $command): string => is_string($command) ? $command : '', $decoded['commands'])),
            'data' => $decoded['data'],
            'tls' => $decoded['tls'],
        ];
    }

    /** Ends the server if it still runs and removes its transcript. */
    public function stop(): void
    {
        if ($this->process !== null) {
            proc_terminate($this->process);
            $this->wait();
        }

        if (is_file($this->transcript)) {
            unlink($this->transcript);
        }
    }

    private function wait(): void
    {
        if ($this->process !== null) {
            proc_close($this->process);
            $this->process = null;
        }
    }
}
