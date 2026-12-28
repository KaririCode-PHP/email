<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit;

use KaririCode\Email\Exception\InvalidHeaderNameException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Header;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Header::class)]
#[UsesClass(Text::class)]
final class HeaderTest extends TestCase
{
    #[Test]
    public function aHeaderKeepsItsNameAndValue(): void
    {
        $header = new Header('List-Unsubscribe', '<https://example.org/unsubscribe/42>');

        self::assertSame('List-Unsubscribe', $header->name);
        self::assertSame('<https://example.org/unsubscribe/42>', $header->value);
        self::assertSame('Ação', new Header('X-Note', 'Ação')->value);
        self::assertSame('', new Header('X-Empty', '')->value);
        self::assertSame(str_repeat('v', 900), new Header('X-Long', str_repeat('v', 900))->value);
        self::assertSame(str_repeat('N', 76), new Header(str_repeat('N', 76), 'v')->name);
        self::assertSame('!~', new Header('!~', 'v')->name);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'colon' => ['X-Bad:Name'];
        yield 'space' => ['X Bad'];
        yield 'UTF-8' => ['X-Não'];
        yield 'line feed' => ["X-Bad\n"];
        yield 'DEL' => ["X-Bad\x7F"];
        yield 'over 76 characters' => [str_repeat('N', 77)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidNames')]
    public function anInvalidNameIsRefused(string $name): void
    {
        $this->expectExceptionObject(InvalidHeaderNameException::malformed());

        new Header($name, 'value');
    }

    /** @return iterable<string, array{string}> */
    public static function reservedNames(): iterable
    {
        foreach (Header::RESERVED as $name) {
            yield $name => [ucwords($name, '-')];
        }

        yield 'any case' => ['bCc'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('reservedNames')]
    public function aFieldTheWriterOwnsIsRefused(string $name): void
    {
        try {
            new Header($name, 'x');
            self::fail('accepted');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::ReservedHeader, $exception->errorCode);
            self::assertStringContainsString('"' . $name . '"', $exception->getMessage());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function injections(): iterable
    {
        yield 'CRLF and a Bcc' => ["x\r\nBcc: victim@example.org"];
        yield 'bare LF' => ["x\nBcc: victim@example.org"];
        yield 'bare CR' => ["x\rBcc: victim@example.org"];
        yield 'NUL' => ["x\0"];
        yield 'invalid UTF-8' => ["\xFF"];
        yield 'over 900 bytes' => [str_repeat('v', 901)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('injections')]
    public function aValueThatCouldStartAnotherHeaderIsRefused(string $value): void
    {
        try {
            new Header('X-Note', $value);
            self::fail('accepted');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::InvalidHeaderValue, $exception->errorCode);
            self::assertStringContainsString('"X-Note"', $exception->getMessage());
            self::assertStringNotContainsString('victim', $exception->getMessage());
        }
    }
}
