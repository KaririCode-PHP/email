<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit;

use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\DuplicateContentIdException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\InvalidSubjectException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Header;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Email::class)]
#[UsesClass(Address::class)]
#[UsesClass(Attachment::class)]
#[UsesClass(Header::class)]
#[UsesClass(Text::class)]
final class EmailTest extends TestCase
{
    #[Test]
    public function aNewMessageHasOnlyItsSenderAndSubject(): void
    {
        $email = new Email(self::address('noreply@example.org'), 'Hello');

        self::assertSame('noreply@example.org', $email->from->address);
        self::assertSame('Hello', $email->subject);
        self::assertSame([], $email->to);
        self::assertSame([], $email->cc);
        self::assertSame([], $email->bcc);
        self::assertSame([], $email->replyTo);
        self::assertNull($email->text);
        self::assertNull($email->html);
        self::assertSame([], $email->attachments);
        self::assertSame([], $email->headers);
        self::assertNull($email->envelopeSender);
        self::assertSame('', new Email(self::address('a@b'))->subject);
    }

    #[Test]
    public function eachWitherReturnsANewMessageAndKeepsTheRest(): void
    {
        $file = Attachment::file('x', 'x.txt', 'text/plain');
        $bounces = self::address('bounces@example.org');
        $original = new Email(self::address('noreply@example.org'), 'Hello');
        $email = $original
            ->withTo(self::address('to1@example.net'), self::address('to2@example.net'))
            ->withTo(self::address('to3@example.net'))
            ->withCc(self::address('cc@example.net'))
            ->withBcc(self::address('bcc@example.net'))
            ->withReplyTo(self::address('support@example.org'))
            ->withText('text')
            ->withHtml('<p>html</p>')
            ->withAttachment($file)
            ->withHeader('X-Campaign', 'winter')
            ->withHeader('X-Campaign', 'again')
            ->withEnvelopeSender($bounces)
            ->withSubject('Changed');

        self::assertSame([], $original->to, 'immutable');
        self::assertSame('Hello', $original->subject);
        self::assertSame(['to1@example.net', 'to2@example.net', 'to3@example.net'], self::addresses($email->to));
        self::assertSame(['cc@example.net'], self::addresses($email->cc));
        self::assertSame(['bcc@example.net'], self::addresses($email->bcc));
        self::assertSame(['support@example.org'], self::addresses($email->replyTo));
        self::assertSame('text', $email->text);
        self::assertSame('<p>html</p>', $email->html);
        self::assertSame([$file], $email->attachments);
        self::assertSame([['X-Campaign', 'winter'], ['X-Campaign', 'again']], array_map(static fn(Header $header): array => [$header->name, $header->value], $email->headers));
        self::assertSame($bounces, $email->envelopeSender);
        self::assertSame('Changed', $email->subject);
        self::assertSame('noreply@example.org', $email->from->address);
    }

    #[Test]
    public function everyWitherCarriesEveryOtherField(): void
    {
        $full = new Email(
            self::address('from@example.org'),
            'S',
            [self::address('to@example.org')],
            [self::address('cc@example.org')],
            [self::address('bcc@example.org')],
            [self::address('reply@example.org')],
            'T',
            'H',
            [Attachment::file('x', 'x.txt')],
            [new Header('X-A', 'a')],
            self::address('bounce@example.org'),
        );

        $copies = [
            $full->withSubject('S'),
            $full->withTo(),
            $full->withCc(),
            $full->withBcc(),
            $full->withReplyTo(),
            $full->withText('T'),
            $full->withHtml('H'),
            $full->withAttachment(),
            $full->withEnvelopeSender($full->envelopeSender ?? self::address('x@y')),
        ];

        foreach ($copies as $copy) {
            self::assertEquals($full, $copy);
        }

        self::assertSame(['X-A', 'X-B'], array_map(static fn(Header $header): string => $header->name, $full->withHeader('X-B', 'b')->headers));
        self::assertEquals($full->headers[0], $full->withHeader('X-B', 'b')->headers[0]);
        self::assertSame('S', $full->withHeader('X-B', 'b')->subject);
        self::assertSame('bounce@example.org', $full->withHeader('X-B', 'b')->sender()->address);
        self::assertSame(['to@example.org'], self::addresses($full->withHeader('X-B', 'b')->to));
        self::assertSame(['cc@example.org'], self::addresses($full->withHeader('X-B', 'b')->cc));
        self::assertSame(['bcc@example.org'], self::addresses($full->withHeader('X-B', 'b')->bcc));
        self::assertSame(['reply@example.org'], self::addresses($full->withHeader('X-B', 'b')->replyTo));
        self::assertSame('T', $full->withHeader('X-B', 'b')->text);
        self::assertSame('H', $full->withHeader('X-B', 'b')->html);
        self::assertCount(1, $full->withHeader('X-B', 'b')->attachments);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidSubjects(): iterable
    {
        yield 'line feed' => ["Hi\nBcc: x@example.org"];
        yield 'carriage return' => ["Hi\r"];
        yield 'NUL' => ["Hi\0"];
        yield 'invalid UTF-8' => ["Hi \xFF"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidSubjects')]
    public function aSubjectOnMoreThanOneLineIsRefused(string $subject): void
    {
        $this->expectExceptionObject(InvalidSubjectException::malformed());

        new Email(self::address('a@b'), $subject);
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidSubjects')]
    public function withSubjectChecksTheSubjectToo(string $subject): void
    {
        $this->expectExceptionObject(InvalidSubjectException::malformed());

        new Email(self::address('a@b'))->withSubject($subject);
    }

    #[Test]
    public function aBodyMustBeValidUtf8ButMaySpanLines(): void
    {
        $email = new Email(self::address('a@b'))->withText("one\r\ntwo\nthree\0")->withHtml("<p>\n</p>");

        self::assertSame("one\r\ntwo\nthree\0", $email->text);

        try {
            $email->withText("\xFF");
            self::fail('accepted');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::InvalidBody, $exception->errorCode);
            self::assertStringContainsString('The text body', $exception->getMessage());
        }

        try {
            $email->withHtml("<p>\xC3\x28</p>");
            self::fail('accepted');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::InvalidBody, $exception->errorCode);
            self::assertStringContainsString('The HTML body', $exception->getMessage());
        }
    }

    #[Test]
    public function twoInlinePartsCannotShareAContentId(): void
    {
        $email = new Email(self::address('a@b'))->withAttachment(Attachment::inline('1', 'logo@example.org', 'image/png'), Attachment::file('2', 'a.txt'), Attachment::file('3', 'a.txt'));

        $this->expectExceptionObject(DuplicateContentIdException::shared('logo@example.org'));
        $email->withAttachment(Attachment::inline('4', 'logo@example.org', 'image/gif'));
    }

    #[Test]
    public function theConstructorChecksTheContentIdsToo(): void
    {
        $this->expectExceptionObject(DuplicateContentIdException::shared('a@b'));

        new Email(self::address('a@b'), attachments: [Attachment::inline('1', 'a@b', 'image/png'), Attachment::inline('2', 'a@b', 'image/png')]);
    }

    #[Test]
    public function addressesAndAttachmentsPassedByNameStillFormLists(): void
    {
        $email = new Email(self::address('a@b'))
            ->withTo(...['first' => self::address('to@example.org')])
            ->withCc(...['first' => self::address('cc@example.org')])
            ->withBcc(...['first' => self::address('bcc@example.org')])
            ->withReplyTo(...['first' => self::address('reply@example.org')])
            ->withAttachment(...['first' => Attachment::file('x', 'x.txt')]);

        self::assertTrue(array_is_list($email->to));
        self::assertTrue(array_is_list($email->cc));
        self::assertTrue(array_is_list($email->bcc));
        self::assertTrue(array_is_list($email->replyTo));
        self::assertTrue(array_is_list($email->attachments));
        self::assertTrue(array_is_list($email->recipients()));
    }

    #[Test]
    public function theEnvelopeSenderIsFromUntilSetApart(): void
    {
        $email = new Email(self::address('noreply@example.org'));

        self::assertSame($email->from, $email->sender());
        self::assertSame('bounces@example.org', $email->withEnvelopeSender(self::address('bounces@example.org'))->sender()->address);
    }

    #[Test]
    public function theEnvelopeRecipientsAreToCcAndBccEachMailboxOnce(): void
    {
        $email = new Email(self::address('noreply@example.org'))
            ->withTo(self::address('ana@example.net'), self::address('bia@example.net'))
            ->withCc(self::address('ana@EXAMPLE.net'), self::address('caio@example.net'))
            ->withBcc(self::address('Ana@example.net'), self::address('bia@example.net'), self::address('davi@example.net'))
            ->withReplyTo(self::address('eva@example.net'));

        self::assertSame(['ana@example.net', 'bia@example.net', 'caio@example.net', 'Ana@example.net', 'davi@example.net'], self::addresses($email->recipients()));
        self::assertSame([], new Email(self::address('a@b'))->withReplyTo(self::address('c@d'))->recipients());
    }

    private static function address(string $address): Address
    {
        return new Address($address);
    }

    /**
     * @param list<Address> $addresses
     *
     * @return list<string>
     */
    private static function addresses(array $addresses): array
    {
        return array_map(static fn(Address $address): string => $address->address, $addresses);
    }
}
