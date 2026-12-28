<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Mime;

use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Core\Mime\HeaderEncoder;
use KaririCode\Email\Core\Mime\MimeMessage;
use KaririCode\Email\Core\Mime\MimePart;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Core\Mime\SystemClock;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\InvalidLimitException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\MessageTooLargeException;
use KaririCode\Email\Exception\NoBodyException;
use KaririCode\Email\Exception\NoRecipientsException;
use KaririCode\Email\Header;
use KaririCode\Email\Tests\Support\Messages;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MimeWriter::class)]
#[CoversClass(MimeMessage::class)]
#[UsesClass(Address::class)]
#[UsesClass(Attachment::class)]
#[UsesClass(Email::class)]
#[UsesClass(Header::class)]
#[UsesClass(HeaderEncoder::class)]
#[UsesClass(MimePart::class)]
#[UsesClass(SystemClock::class)]
#[UsesClass(Text::class)]
final class MimeWriterTest extends TestCase
{
    /** @return iterable<string, array{Email, string}> */
    public static function fixtures(): iterable
    {
        yield 'a text body' => [Messages::simple(), 'simple.eml'];
        yield 'every kind of part' => [Messages::everything(), 'everything.eml'];
        yield 'Bcc only and an HTML body' => [Messages::bccOnly(), 'bcc-only.eml'];
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function theMessageIsWrittenByteForByte(Email $email, string $fixture): void
    {
        $message = Messages::writer()->write($email);

        self::assertSame(self::fixture($fixture), $message->raw);
        self::assertSame('<16c72e0c2e0b78157e3a116d86d90461@' . $email->from->domain() . '>', $message->messageId);
        self::assertStringContainsString("\r\nMessage-ID: " . $message->messageId . "\r\n", $message->raw);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function theMessageIsSevenBitWithCrlfLinesOfAtMost998Octets(Email $email): void
    {
        $raw = Messages::writer()->write($email)->raw;

        self::assertMatchesRegularExpression('/\A[\x00-\x7F]*\z/', $raw);
        self::assertDoesNotMatchRegularExpression('/\r(?!\n)|(?<!\r)\n/', $raw, 'a bare CR or LF');
        self::assertStringEndsWith("\r\n", $raw);

        foreach (explode("\r\n", $raw) as $line) {
            self::assertLessThanOrEqual(998, strlen($line));
        }

        $body = substr($raw, (int) strpos($raw, "\r\n\r\n") + 4);
        self::assertDoesNotMatchRegularExpression('/[ \t]\r\n/', $body, 'white space at the end of a body line');
    }

    #[Test]
    public function theHeaderNeverShowsBcc(): void
    {
        $raw = Messages::writer()->write(Messages::everything())->raw;

        self::assertStringNotContainsString('auditoria', $raw);
        self::assertStringNotContainsStringIgnoringCase("\r\nBcc:", $raw);
    }

    #[Test]
    public function aBodyWithoutLineBreaksEndsInCrlfOnce(): void
    {
        $email = new Email(new Address('a@example.org'))->withTo(new Address('b@example.org'))->withText('one');

        self::assertStringEndsWith("\r\n\r\none\r\n", Messages::writer()->write($email)->raw);
    }

    /** @return iterable<string, array{string, string}> */
    public static function trailingWhiteSpace(): iterable
    {
        yield 'a short line' => ['fim ', "fim=20\r\n"];
        yield 'a tab' => ["fim\t", "fim=09\r\n"];
        yield 'a space before a line break' => ["fim \nmais", "fim=20\r\nmais\r\n"];
        yield 'a line of 74 characters' => [str_repeat('x', 73) . ' ', str_repeat('x', 73) . "=20\r\n"];
        yield 'a line of 75 characters' => [str_repeat('x', 74) . ' ', str_repeat('x', 74) . "=\r\n=20\r\n"];
        yield 'after a soft line break' => [str_repeat('x', 76) . ' ', str_repeat('x', 75) . "=\r\nx=20\r\n"];
        yield 'a second line of 74 characters' => ["a\n" . str_repeat('x', 73) . ' ', "a\r\n" . str_repeat('x', 73) . "=20\r\n"];
        yield 'a second line of 75 characters' => ["a\n" . str_repeat('x', 74) . ' ', "a\r\n" . str_repeat('x', 74) . "=\r\n=20\r\n"];
    }

    #[Test]
    #[DataProvider('trailingWhiteSpace')]
    public function whiteSpaceAtTheEndOfALineIsEncoded(string $text, string $body): void
    {
        $email = new Email(new Address('a@example.org'))->withTo(new Address('b@example.org'))->withText($text);
        $raw = Messages::writer()->write($email)->raw;

        self::assertStringEndsWith("quoted-printable\r\n\r\n" . $body, $raw);
    }

    #[Test]
    public function everyInlinePartAndEveryFileIsWritten(): void
    {
        $email = Messages::simple()
            ->withHtml('<img src="cid:a@example.org"><img src="cid:b@example.org">')
            ->withAttachment(
                Attachment::inline('A', 'a@example.org', 'image/png'),
                Attachment::file('1', 'one.txt', 'text/plain'),
                Attachment::inline('B', 'b@example.org', 'image/gif'),
                Attachment::file('2', 'two.txt', 'text/plain'),
            );
        $raw = Messages::writer()->write($email)->raw;

        self::assertSame(1, substr_count($raw, 'Content-ID: <a@example.org>'));
        self::assertSame(1, substr_count($raw, 'Content-ID: <b@example.org>'));
        self::assertSame(1, substr_count($raw, 'filename="one.txt"'));
        self::assertSame(1, substr_count($raw, 'filename="two.txt"'));
        self::assertLessThan(strpos($raw, 'filename="one.txt"'), strpos($raw, 'Content-ID: <b@example.org>'), 'the inline parts sit inside related, before the files');
    }

    #[Test]
    #[Group('fail-closed')]
    public function theCheckBeforeEncodingCountsBothBodiesAndTheAttachments(): void
    {
        $email = new Email(new Address('a@example.org'))->withTo(new Address('b@example.org'))
            ->withText('t')
            ->withHtml(str_repeat('h', 1500))
            ->withAttachment(Attachment::file(str_repeat('f', 600), 'f.bin'));

        $this->expectExceptionObject(MessageTooLargeException::beyondWriterLimit(2101, 2000));

        Messages::writer(maxBytes: 2000)->write($email);
    }

    #[Test]
    public function aMessageNeedsARecipient(): void
    {
        $this->expectExceptionObject(NoRecipientsException::inMessage());

        Messages::writer()->write(new Email(new Address('a@example.org'))->withText('x'));
    }

    #[Test]
    public function aMessageNeedsABody(): void
    {
        $this->expectExceptionObject(NoBodyException::inMessage());

        Messages::writer()->write(new Email(new Address('a@example.org'))->withTo(new Address('b@example.org')));
    }

    #[Test]
    public function anEmptyTextIsStillABody(): void
    {
        $email = new Email(new Address('a@example.org'))->withTo(new Address('b@example.org'))->withText('');

        self::assertStringEndsWith("quoted-printable\r\n\r\n\r\n", Messages::writer()->write($email)->raw);
    }

    #[Test]
    #[Group('fail-closed')]
    public function contentOverTheLimitIsRefusedBeforeAnyEncoding(): void
    {
        $email = Messages::simple()->withAttachment(Attachment::file(str_repeat('a', 2000), 'a.bin'));

        try {
            Messages::writer(maxBytes: 2000)->write($email);
            self::fail('written');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::MessageTooLarge, $exception->errorCode);
            self::assertSame('[MAIL_3913] The message takes 2035 bytes, more than the 2000 the writer accepts.', $exception->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMessageThatGrowsOverTheLimitOnceEncodedIsRefused(): void
    {
        $email = Messages::simple()->withAttachment(Attachment::file(str_repeat('a', 1500), 'a.bin'));

        try {
            Messages::writer(maxBytes: 2000)->write($email);
            self::fail('written');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::MessageTooLarge, $exception->errorCode);
            self::assertMatchesRegularExpression('/\A\[MAIL_3913\] The message takes \d{4} bytes, more than the 2000 the writer accepts\.\z/', $exception->getMessage());
        }
    }

    #[Test]
    public function aMessageExactlyAtTheLimitIsWritten(): void
    {
        $size = strlen(Messages::writer()->write(Messages::everything())->raw);

        self::assertSame($size, strlen(Messages::writer(maxBytes: $size)->write(Messages::everything())->raw));
        $this->expectExceptionObject(MessageTooLargeException::beyondWriterLimit($size, $size - 1));
        Messages::writer(maxBytes: $size - 1)->write(Messages::everything());
    }

    #[Test]
    public function theLimitIsAtLeast1024Bytes(): void
    {
        self::assertSame(1024, new MimeWriter(1024)->maxBytes);
        self::assertSame(26_214_400, new MimeWriter()->maxBytes);

        $this->expectExceptionObject(InvalidLimitException::belowMinimum(1024));
        new MimeWriter(1023);
    }

    #[Test]
    public function eachWriteDrawsANewMessageIdAndNewBoundaries(): void
    {
        $writer = Messages::writer();
        $first = $writer->write(Messages::everything());
        $second = $writer->write(Messages::everything());

        self::assertNotSame($first->messageId, $second->messageId);
        self::assertNotSame($first->raw, $second->raw);
        self::assertMatchesRegularExpression('/\A<[0-9a-f]{32}@example\.org>\z/', $second->messageId);
        self::assertSame(3, preg_match_all('/boundary="=_[0-9a-f]{24}"/', $second->raw));
    }

    #[Test]
    public function theDefaultWriterUsesTheSystemClockAndASecureRandomizer(): void
    {
        $before = time();
        $message = new MimeWriter()->write(Messages::simple());

        self::assertMatchesRegularExpression('/\A<[0-9a-f]{32}@example\.org>\z/', $message->messageId);
        self::assertStringStartsWith('Date: ', $message->raw);
        self::assertGreaterThanOrEqual($before, strtotime(substr($message->raw, 6, (int) strpos($message->raw, "\r\n") - 6)));
    }

    private static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/Fixture/' . $name);
    }
}
