<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Support;

/**
 * A one-connection SMTP server for the integration tests, run in a child
 * process by SmtpServerProcess. It prints its port, serves one client and
 * writes what it received to a JSON transcript.
 *
 * Modes: plain (AUTH without TLS, for a loopback client), starttls,
 * starttls-early (plain text after the reply to STARTTLS), starttls-old
 * (TLS 1.1 and nothing newer), implicit (TLS from the first byte), close
 * (greets, then hangs up), long-line (a greeting with no line end) and
 * silent (never greets).
 */
final class FakeSmtpServer
{
    private const int CRYPTO = STREAM_CRYPTO_METHOD_TLSv1_2_SERVER | STREAM_CRYPTO_METHOD_TLSv1_3_SERVER;

    private const int OLD_CRYPTO = STREAM_CRYPTO_METHOD_TLSv1_1_SERVER;

    /** What starttls-early sends in the same write as its reply to STARTTLS. */
    private const string EARLY = "\r\n250-localhost\r\n250 AUTH LOGIN";

    /** @var list<string> */
    private array $commands = [];

    private string $data = '';

    private bool $tls;

    /** @param resource $client */
    private function __construct(private readonly mixed $client, private readonly string $mode)
    {
        $this->tls = $mode === 'implicit';
    }

    /**
     * @param list<string> $arguments the script, the mode, the transcript file, then the certificate and key files
     */
    public static function main(array $arguments): int
    {
        $mode = $arguments[1] ?? 'plain';
        $tls = ['local_cert' => $arguments[3] ?? '', 'local_pk' => $arguments[4] ?? '', 'crypto_method' => self::CRYPTO];

        if ($mode === 'starttls-old') {
            // OpenSSL 3 signs a TLS 1.1 handshake only at security level 0.
            $tls = ['ciphers' => 'DEFAULT@SECLEVEL=0', 'crypto_method' => self::OLD_CRYPTO] + $tls;
        }

        $context = stream_context_create(['ssl' => $tls]);
        $server = stream_socket_server(($mode === 'implicit' ? 'tls' : 'tcp') . '://127.0.0.1:0', $errorCode, $errorText, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);

        if ($server === false) {
            fwrite(STDERR, "{$errorCode} {$errorText}\n");

            return 1;
        }

        $name = (string) stream_socket_get_name($server, false);
        fwrite(STDOUT, substr($name, (int) strrpos($name, ':') + 1) . "\n");
        fflush(STDOUT);

        set_error_handler(static fn(): bool => true);
        $client = stream_socket_accept($server, 10.0);
        restore_error_handler();

        if ($client === false) {
            return 0;
        }

        stream_set_timeout($client, 10);
        $session = new self($client, $mode);
        $session->serve();
        file_put_contents($arguments[2] ?? 'php://stderr', json_encode(['commands' => $session->commands, 'data' => $session->data, 'tls' => $session->tls], JSON_THROW_ON_ERROR));

        return 0;
    }

    private function serve(): void
    {
        if ($this->mode === 'silent' || $this->mode === 'long-line') {
            fwrite($this->client, $this->mode === 'long-line' ? '220 ' . str_repeat('x', 4000) : '');
            fread($this->client, 1);

            return;
        }

        $this->send('220 localhost ESMTP test server');

        if ($this->mode === 'close') {
            fclose($this->client);

            return;
        }

        while (($line = fgets($this->client)) !== false) {
            $this->commands[] = rtrim($line, "\r\n");

            if (!$this->answer(rtrim($line, "\r\n"))) {
                return;
            }
        }
    }

    private function answer(string $line): bool
    {
        switch (strtoupper(explode(' ', $line)[0])) {
            case 'EHLO':
                $this->ehlo();

                return true;

            case 'STARTTLS':
                $this->send('220 2.0.0 Ready to start TLS' . ($this->mode === 'starttls-early' ? self::EARLY : ''));
                set_error_handler(static fn(): bool => true);
                $this->tls = stream_socket_enable_crypto($this->client, true, $this->mode === 'starttls-old' ? self::OLD_CRYPTO : self::CRYPTO) === true;
                restore_error_handler();

                return $this->tls;

            case 'AUTH':
                $this->send($line === 'AUTH PLAIN ' . base64_encode("\0ana\0secret") ? '235 2.7.0 Accepted' : '535 5.7.8 Refused');

                return true;

            case 'DATA':
                $this->send('354 End data with <CRLF>.<CRLF>');
                $this->readData();
                $this->send('250 2.0.0 Queued as TEST');

                return true;

            case 'QUIT':
                $this->send('221 2.0.0 Bye');

                return false;

            default:
                $this->send('250 2.0.0 OK');

                return true;
        }
    }

    private function ehlo(): void
    {
        $keywords = ['localhost'];

        if (str_starts_with($this->mode, 'starttls') && !$this->tls) {
            $keywords[] = 'STARTTLS';
        }

        $keywords[] = 'SIZE 1000000';

        if ($this->tls || $this->mode === 'plain') {
            $keywords[] = 'AUTH PLAIN LOGIN';
        }

        foreach ($keywords as $index => $keyword) {
            $this->send('250' . ($index === count($keywords) - 1 ? ' ' : '-') . $keyword);
        }
    }

    private function readData(): void
    {
        while (($line = fgets($this->client)) !== false && $line !== ".\r\n") {
            $this->data .= str_starts_with($line, '.') ? substr($line, 1) : $line;
        }
    }

    private function send(string $line): void
    {
        fwrite($this->client, $line . "\r\n");
    }
}
