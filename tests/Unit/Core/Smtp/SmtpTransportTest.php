<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Core\Mime\HeaderEncoder;
use KaririCode\Email\Core\Mime\MimeMessage;
use KaririCode\Email\Core\Mime\MimePart;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Core\Smtp\Capabilities;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Smtp\SmtpSession;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Core\Smtp\SmtpTransport;
use KaririCode\Email\Core\Smtp\StreamConnector;
use KaririCode\Email\Core\Transport\FailoverTransport;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\ConnectFailedException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Header;
use KaririCode\Email\SentMessage;
use KaririCode\Email\Tests\Support\Messages;
use KaririCode\Email\Tests\Support\ScriptedConnection;
use KaririCode\Email\Tests\Support\ScriptedConnector;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpTransport::class)]
#[CoversClass(SentMessage::class)]
#[UsesClass(Address::class)]
#[UsesClass(Attachment::class)]
#[UsesClass(Capabilities::class)]
#[UsesClass(Email::class)]
#[UsesClass(FailoverTransport::class)]
#[UsesClass(Header::class)]
#[UsesClass(HeaderEncoder::class)]
#[UsesClass(MimeMessage::class)]
#[UsesClass(MimePart::class)]
#[UsesClass(MimeWriter::class)]
#[UsesClass(SmtpReply::class)]
#[UsesClass(SmtpSession::class)]
#[UsesClass(SmtpSettings::class)]
#[UsesClass(Text::class)]
final class SmtpTransportTest extends TestCase
{
    private const array SESSION = ['220 mx ESMTP', '250-mx', '250 SIZE 100000', '250 OK', '250 OK', '250 OK', '354 Go', '250 Queued', '221 Bye'];

    #[Test]
    public function aMessageIsWrittenSentAndTheConnectionClosed(): void
    {
        $connection = new ScriptedConnection(self::SESSION);
        $connector = new ScriptedConnector($connection);
        $settings = SmtpSettings::unencrypted();
        $email = Messages::simple()->withBcc(new Address('audit@example.org'))->withEnvelopeSender(new Address('bounces@example.org'));

        $sent = new SmtpTransport($settings, Messages::writer(), $connector)->send($email);
        $raw = Messages::writer()->write($email)->raw;

        self::assertSame($settings, $connector->settings);
        self::assertSame(1, $connector->connects);
        self::assertSame(1, $connection->closes);
        self::assertSame(0, $connection->remaining());
        self::assertSame('<16c72e0c2e0b78157e3a116d86d90461@example.org>', $sent->messageId);
        self::assertSame('bounces@example.org', $sent->sender->address);
        self::assertSame(['ana@example.net', 'audit@example.org'], array_map(static fn(Address $address): string => $address->address, $sent->recipients));
        self::assertSame(strlen($raw), $sent->bytes);
        self::assertSame(
            'EHLO localhost|MAIL FROM:<bounces@example.org> SIZE=' . strlen($raw) . '|RCPT TO:<ana@example.net>|RCPT TO:<audit@example.org>|DATA|',
            substr($connection->commands(), 0, (int) strpos($connection->commands(), '|DATA|') + 6),
        );
        self::assertStringEndsWith("|QUIT", $connection->commands());
        self::assertSame($raw . ".\r\n", $connection->written[5]);
    }

    #[Test]
    public function theConnectionIsClosedWhenTheDeliveryFails(): void
    {
        $connection = new ScriptedConnection(['220 mx ESMTP', '250 mx', '550 5.7.1 Sender denied']);

        try {
            new SmtpTransport(SmtpSettings::unencrypted(), Messages::writer(), new ScriptedConnector($connection))->send(Messages::simple());
            self::fail('sent');
        } catch (DeliveryRejectedException $exception) {
            self::assertSame('MAIL', $exception->command);
        }

        self::assertSame(1, $connection->closes);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailoverDoesNotMoveOnWhenTheAnswerToTheDataDecidesNothing(): void
    {
        $first = new ScriptedConnector(new ScriptedConnection(['220 mx ESMTP', '250 mx', '250 OK', '250 OK', '354 Go', '354 Again']));
        $second = new ScriptedConnector(new ScriptedConnection(self::SESSION));
        $transports = array_map(static fn(ScriptedConnector $connector): SmtpTransport => new SmtpTransport(SmtpSettings::unencrypted(), Messages::writer(), $connector), [$first, $second]);

        try {
            new FailoverTransport(...$transports)->send(Messages::simple());
            self::fail('sent');
        } catch (DeliveryUncertainException $exception) {
            self::assertSame(MailCode::Uncertain, $exception->errorCode);
        }

        self::assertSame([1, 0], [$first->connects, $second->connects]);
    }

    #[Test]
    public function aMessageTheWriterRefusesNeverOpensAConnection(): void
    {
        $connector = new ScriptedConnector(new ScriptedConnection([]));

        try {
            new SmtpTransport(SmtpSettings::unencrypted(), Messages::writer(), $connector)->send(new Email(new Address('a@example.org'))->withText('x'));
            self::fail('sent');
        } catch (InvalidMessageException) {
            self::assertSame(0, $connector->connects);
        }
    }

    #[Test]
    public function aConnectFailureReachesTheCaller(): void
    {
        $this->expectExceptionObject(ConnectFailedException::withError(111));

        new SmtpTransport(SmtpSettings::unencrypted(), Messages::writer(), new ScriptedConnector(ConnectFailedException::withError(111)))->send(Messages::simple());
    }

    #[Test]
    public function theDefaultsAreTheMimeWriterAndTheStreamConnector(): void
    {
        $transport = new SmtpTransport(SmtpSettings::unencrypted());

        self::assertSame('127.0.0.1', $transport->settings->host);
        self::assertInstanceOf(StreamConnector::class, new \ReflectionProperty($transport, 'connector')->getValue($transport));
    }
}
