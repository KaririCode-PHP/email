<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use KaririCode\Email\Core\Smtp\SmtpReply;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpReply::class)]
final class SmtpReplyTest extends TestCase
{
    /** @return iterable<string, array{string, ?string}> */
    public static function enhancedCodes(): iterable
    {
        yield 'with text' => ['5.1.1 User unknown', '5.1.1'];
        yield 'alone' => ['2.0.0', '2.0.0'];
        yield 'three digits each' => ['4.123.456 x', '4.123.456'];
        yield 'none' => ['OK', null];
        yield 'glued to the text' => ['5.1.1User', null];
        yield 'class 3' => ['3.1.1 x', null];
        yield 'four digits' => ['5.1234.1 x', null];
        yield 'not at the start' => ['x 5.1.1', null];
    }

    #[Test]
    #[DataProvider('enhancedCodes')]
    public function theEnhancedCodeOpensTheFirstLine(string $line, ?string $expected): void
    {
        $reply = new SmtpReply(550, [$line, '5.7.1 second line']);

        self::assertSame($expected, $reply->enhancedCode());
        self::assertSame($expected === null ? '550' : '550 ' . $expected, $reply->summary());
    }

    #[Test]
    public function theTextIsTheLinesJoinedByLineFeeds(): void
    {
        self::assertSame("mx.example.org\nPIPELINING\nSIZE 1000", new SmtpReply(250, ['mx.example.org', 'PIPELINING', 'SIZE 1000'])->text());
        self::assertSame('', new SmtpReply(250, [''])->text());
    }

    /** @return iterable<int, array{int, bool, bool}> */
    public static function classes(): iterable
    {
        yield [199, false, false];
        yield [200, false, true];
        yield [250, false, true];
        yield [299, false, true];
        yield [300, false, false];
        yield [354, false, false];
        yield [399, false, false];
        yield [400, true, false];
        yield [450, true, false];
        yield [499, true, false];
        yield [500, false, false];
        yield [554, false, false];
    }

    #[Test]
    #[DataProvider('classes')]
    public function theFirstDigitSaysWhetherToRetry(int $code, bool $transient, bool $success): void
    {
        $reply = new SmtpReply($code, ['x']);

        self::assertSame($transient, $reply->isTransient());
        self::assertSame($success, $reply->isSuccess());
        self::assertSame($code, $reply->code);
        self::assertSame(['x'], $reply->lines);
    }
}
