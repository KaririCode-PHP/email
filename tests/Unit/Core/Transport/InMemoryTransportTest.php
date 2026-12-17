<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Transport;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Mime\HeaderEncoder;
use KaririCode\Email\Core\Mime\MimeMessage;
use KaririCode\Email\Core\Mime\MimePart;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Core\Mime\SystemClock;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Header;
use KaririCode\Email\SentMessage;
use KaririCode\Email\Tests\Support\Messages;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryTransport::class)]
#[UsesClass(Address::class)]
#[UsesClass(Email::class)]
#[UsesClass(Header::class)]
#[UsesClass(HeaderEncoder::class)]
#[UsesClass(MimeMessage::class)]
#[UsesClass(MimePart::class)]
#[UsesClass(MimeWriter::class)]
#[UsesClass(SentMessage::class)]
#[UsesClass(SystemClock::class)]
#[UsesClass(Text::class)]
final class InMemoryTransportTest extends TestCase
{
    #[Test]
    public function everySentEmailAndItsWrittenMessageAreKept(): void
    {
        $transport = new InMemoryTransport(Messages::writer());
        $first = Messages::simple();
        $second = Messages::bccOnly();

        $sent = $transport->send($first);
        $transport->send($second);

        self::assertSame([$first, $second], $transport->emails);
        self::assertCount(2, $transport->messages);
        self::assertSame($sent->messageId, $transport->messages[0]->messageId);
        self::assertSame(strlen($transport->messages[0]->raw), $sent->bytes);
        self::assertSame($first->from, $sent->sender);
        self::assertSame(['ana@example.net'], array_map(static fn(Address $address): string => $address->address, $sent->recipients));
    }

    #[Test]
    public function aRefusedMessageLeavesNoTrace(): void
    {
        $transport = new InMemoryTransport();

        try {
            $transport->send(new Email(new Address('a@example.org'))->withText('x'));
            self::fail('sent');
        } catch (InvalidMessageException) {
            self::assertSame([], $transport->emails);
            self::assertSame([], $transport->messages);
        }
    }

    #[Test]
    public function theDefaultWriterIsUsedWhenNoneIsGiven(): void
    {
        $transport = new InMemoryTransport();
        $transport->send(Messages::simple());

        self::assertStringStartsWith('Date: ', $transport->messages[0]->raw);
    }
}
