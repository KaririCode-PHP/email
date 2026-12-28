<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Integration;

use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Core\Mime\HeaderEncoder;
use KaririCode\Email\Core\Mime\MimeMessage;
use KaririCode\Email\Core\Mime\MimePart;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Core\Smtp\Capabilities;
use KaririCode\Email\Core\Smtp\Encryption;
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Smtp\SmtpSession;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Core\Smtp\SmtpTransport;
use KaririCode\Email\Core\Smtp\StreamConnection;
use KaririCode\Email\Core\Smtp\StreamConnector;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\ConnectionLostException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\ReplyTooLongException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\Header;
use KaririCode\Email\SentMessage;
use KaririCode\Email\Tests\Support\Messages;
use KaririCode\Email\Tests\Support\SmtpServerProcess;
use KaririCode\Email\Tests\Support\TestCertificate;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/** The transport over real sockets: a PHP SMTP server in a child process, plain and with TLS (ADR-003). */
#[CoversClass(StreamConnector::class)]
#[CoversClass(StreamConnection::class)]
#[UsesClass(Address::class)]
#[UsesClass(Attachment::class)]
#[UsesClass(Capabilities::class)]
#[UsesClass(Email::class)]
#[UsesClass(Header::class)]
#[UsesClass(HeaderEncoder::class)]
#[UsesClass(MimeMessage::class)]
#[UsesClass(MimePart::class)]
#[UsesClass(MimeWriter::class)]
#[UsesClass(SentMessage::class)]
#[UsesClass(SmtpCredentials::class)]
#[UsesClass(SmtpReply::class)]
#[UsesClass(SmtpSession::class)]
#[UsesClass(SmtpSettings::class)]
#[UsesClass(SmtpTransport::class)]
#[UsesClass(Text::class)]
final class StreamConnectorTest extends TestCase
{
    private static string $directory = '';

    private static ?TestCertificate $certificate = null;

    private ?SmtpServerProcess $server = null;

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir() . '/kariricode-email-' . bin2hex(random_bytes(6));
        mkdir(self::$directory, 0o700);
        self::$certificate = TestCertificate::forLocalhost(self::$directory);
    }

    public static function tearDownAfterClass(): void
    {
        array_map(unlink(...), glob(self::$directory . '/*') ?: []);
        rmdir(self::$directory);
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
    }

    #[Test]
    public function aMessageCrossesAPlainConnectionByteForByte(): void
    {
        $server = $this->start('plain');
        $email = Messages::everything()->withAttachment(Attachment::file(random_bytes(200_000), 'big.bin'));
        $raw = Messages::writer()->write($email)->raw;

        $sent = new SmtpTransport(SmtpSettings::unencrypted('127.0.0.1', $server->port), Messages::writer())->send($email);
        $transcript = $server->transcript();

        self::assertSame($raw, $transcript['data'], 'the data after the server undoes the dot-stuffing');
        self::assertSame(strlen($raw), $sent->bytes);
        self::assertSame([
            'EHLO localhost',
            'MAIL FROM:<noreply@example.org> SIZE=' . strlen($raw),
            'RCPT TO:<ana@example.net>',
            'RCPT TO:<bia@example.net>',
            'RCPT TO:<caio@example.net>',
            'RCPT TO:<auditoria@example.org>',
            'DATA',
            'QUIT',
        ], $transcript['commands']);
        self::assertFalse($transcript['tls']);
    }

    #[Test]
    public function credentialsCrossALoopbackConnectionWithoutTls(): void
    {
        $server = $this->start('plain');

        new SmtpTransport(new SmtpSettings('127.0.0.1', $server->port, Encryption::None, SmtpCredentials::password('ana', 'secret')), Messages::writer())->send(Messages::simple());

        self::assertSame('AUTH PLAIN ' . base64_encode("\0ana\0secret"), $server->transcript()['commands'][1]);
    }

    #[Test]
    public function startTlsUpgradesBeforeTheCredentials(): void
    {
        $server = $this->start('starttls');

        new SmtpTransport($this->settings($server, Encryption::StartTls), Messages::writer())->send(Messages::simple());
        $transcript = $server->transcript();

        self::assertTrue($transcript['tls']);
        self::assertSame(['EHLO localhost', 'STARTTLS', 'EHLO localhost', 'AUTH PLAIN ' . base64_encode("\0ana\0secret")], array_slice($transcript['commands'], 0, 4));
        self::assertSame(Messages::writer()->write(Messages::simple())->raw, $transcript['data']);
    }

    #[Test]
    public function implicitTlsEncryptsFromTheFirstByte(): void
    {
        $server = $this->start('implicit');

        new SmtpTransport($this->settings($server, Encryption::Implicit), Messages::writer())->send(Messages::simple());
        $transcript = $server->transcript();

        self::assertTrue($transcript['tls']);
        self::assertSame('EHLO localhost', $transcript['commands'][0]);
        self::assertNotContains('STARTTLS', $transcript['commands']);
    }

    /** @return iterable<string, array{string, Encryption, bool, string}> */
    public static function untrustedServers(): iterable
    {
        yield 'implicit TLS, a certificate no CA signed' => ['implicit', Encryption::Implicit, false, 'localhost'];
        yield 'STARTTLS, a certificate no CA signed' => ['starttls', Encryption::StartTls, false, 'localhost'];
        yield 'implicit TLS, a certificate for another name' => ['implicit', Encryption::Implicit, true, '127.0.0.1'];
        yield 'STARTTLS, a certificate for another name' => ['starttls', Encryption::StartTls, true, '127.0.0.1'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('untrustedServers')]
    public function aCertificateThatDoesNotCheckOutEndsTheConnection(string $mode, Encryption $encryption, bool $withCaFile, string $host): void
    {
        $server = $this->start($mode);
        $settings = new SmtpSettings($host, $server->port, $encryption, SmtpCredentials::password('ana', 'secret'), 5.0, caFile: $withCaFile ? self::certificate()->certificateFile : null);

        try {
            new SmtpTransport($settings, Messages::writer())->send(Messages::simple());
            self::fail('sent');
        } catch (ConnectionFailedException $exception) {
            self::assertSame(MailCode::TlsFailed, $exception->errorCode);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function unsafeUpgrades(): iterable
    {
        yield 'plain text sent ahead of the handshake' => ['starttls-early'];
        yield 'TLS 1.1 and nothing newer' => ['starttls-old'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('unsafeUpgrades')]
    public function anUnsafeStartTlsUpgradeEndsBeforeTheCredentials(string $mode): void
    {
        $server = $this->start($mode);

        try {
            new SmtpTransport($this->settings($server, Encryption::StartTls), Messages::writer())->send(Messages::simple());
            self::fail('sent');
        } catch (ConnectionFailedException $exception) {
            self::assertSame(MailCode::TlsFailed, $exception->errorCode);
        }

        $transcript = $server->transcript();
        self::assertSame(['EHLO localhost', 'STARTTLS'], $transcript['commands']);
        self::assertFalse($transcript['tls']);
    }

    #[Test]
    public function aClosedPortCannotBeReached(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        try {
            new StreamConnector()->connect(new SmtpSettings('127.0.0.1', (int) substr($name, (int) strrpos($name, ':') + 1), Encryption::None, timeoutSeconds: 5.0));
            self::fail('connected');
        } catch (ConnectionFailedException $exception) {
            self::assertSame(MailCode::ConnectFailed, $exception->errorCode);
            self::assertMatchesRegularExpression('/\(error [1-9]\d*\)\.\z/', $exception->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aServerThatNeverGreetsTimesOut(): void
    {
        $server = $this->start('silent');
        $started = microtime(true);

        try {
            new SmtpTransport(new SmtpSettings('127.0.0.1', $server->port, Encryption::None, timeoutSeconds: 0.4), Messages::writer())->send(Messages::simple());
            self::fail('sent');
        } catch (SmtpTimeoutException $exception) {
            self::assertSame('[MAIL_3955] The SMTP server did not answer within 0.4 seconds.', $exception->getMessage());
        }

        self::assertLessThan(5.0, microtime(true) - $started);
    }

    #[Test]
    public function aServerThatHangsUpLosesTheConnection(): void
    {
        $server = $this->start('close');

        $this->expectExceptionObject(ConnectionLostException::closedByServer());

        new SmtpTransport(new SmtpSettings('127.0.0.1', $server->port, Encryption::None, timeoutSeconds: 5.0), Messages::writer())->send(Messages::simple());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aReplyLineWithoutAnEndIsCutAt2048Bytes(): void
    {
        $server = $this->start('long-line');

        $this->expectExceptionObject(ReplyTooLongException::lineTooLong(2048));

        new SmtpTransport(new SmtpSettings('127.0.0.1', $server->port, Encryption::None, timeoutSeconds: 5.0), Messages::writer())->send(Messages::simple());
    }

    #[Test]
    public function aConnectionCanBeClosedTwice(): void
    {
        $server = $this->start('plain');
        $connection = new StreamConnector()->connect(new SmtpSettings('127.0.0.1', $server->port, Encryption::None, timeoutSeconds: 5.0));

        self::assertSame('220 localhost ESMTP test server', $connection->readLine());
        $connection->close();
        $connection->close();

        $this->expectExceptionObject(ConnectionLostException::closedByServer());
        $connection->readLine();
    }

    private function start(string $mode): SmtpServerProcess
    {
        return $this->server = SmtpServerProcess::start($mode, self::certificate());
    }

    private function settings(SmtpServerProcess $server, Encryption $encryption): SmtpSettings
    {
        return new SmtpSettings('localhost', $server->port, $encryption, SmtpCredentials::password('ana', 'secret'), 5.0, caFile: self::certificate()->certificateFile);
    }

    private static function certificate(): TestCertificate
    {
        return self::$certificate ?? throw new \LogicException('setUpBeforeClass creates the certificate.');
    }
}
