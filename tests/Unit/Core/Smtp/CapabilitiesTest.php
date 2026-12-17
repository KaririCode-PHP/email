<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use KaririCode\Email\Core\Smtp\Capabilities;
use KaririCode\Email\Core\Smtp\SmtpReply;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Capabilities::class)]
#[UsesClass(SmtpReply::class)]
final class CapabilitiesTest extends TestCase
{
    #[Test]
    public function theKeywordsComeFromEveryLineButTheFirst(): void
    {
        $capabilities = self::ehlo('mx.example.org greets you', 'pipelining', 'STARTTLS', 'SIZE 35882577', 'AUTH plain LOGIN', '8BITMIME');

        self::assertTrue($capabilities->has('STARTTLS'));
        self::assertTrue($capabilities->has('starttls'));
        self::assertTrue($capabilities->has('PIPELINING'));
        self::assertFalse($capabilities->has('MX.EXAMPLE.ORG'), 'the greeting line');
        self::assertFalse($capabilities->has('SMTPUTF8'));
        self::assertSame(['PLAIN', 'LOGIN'], $capabilities->authMechanisms());
        self::assertSame(35_882_577, $capabilities->sizeLimit());
    }

    #[Test]
    public function theOldAuthEqualsFormJoinsTheStandardOne(): void
    {
        self::assertSame(['LOGIN', 'PLAIN', 'XOAUTH2'], self::ehlo('mx', 'AUTH=LOGIN PLAIN', 'AUTH xoauth2')->authMechanisms());
        self::assertSame(['LOGIN'], self::ehlo('mx', 'AUTH=LOGIN')->authMechanisms());
        self::assertSame(['PLAIN'], self::ehlo('mx', ' AUTH  PLAIN ')->authMechanisms());
    }

    #[Test]
    public function aServerWithoutAuthOffersNoMechanism(): void
    {
        self::assertSame([], self::ehlo('mx', 'SIZE 10')->authMechanisms());
        self::assertSame([], self::ehlo('mx')->authMechanisms());
        self::assertSame([], self::ehlo('mx', 'AUTH')->authMechanisms());
    }

    /** @return iterable<string, array{string, ?int}> */
    public static function sizes(): iterable
    {
        yield 'a number' => ['SIZE 1000', 1000];
        yield 'eighteen digits' => ['SIZE 999999999999999999', 999_999_999_999_999_999];
        yield 'no number' => ['SIZE', null];
        yield 'zero: no limit' => ['SIZE 0', null];
        yield 'a leading zero' => ['SIZE 0100', null];
        yield 'nineteen digits' => ['SIZE 1000000000000000000', null];
        yield 'not a number' => ['SIZE big', null];
        yield 'two numbers' => ['SIZE 10 20', null];
    }

    #[Test]
    #[DataProvider('sizes')]
    public function theSizeLimitIsAPositiveNumberOrNone(string $line, ?int $expected): void
    {
        $capabilities = self::ehlo('mx', $line);

        self::assertTrue($capabilities->has('SIZE'));
        self::assertSame($expected, $capabilities->sizeLimit());
    }

    #[Test]
    public function aKeywordSentTwiceJoinsItsParameters(): void
    {
        self::assertSame(10, self::ehlo('mx', 'SIZE', 'SIZE 10')->sizeLimit());
        self::assertSame(['PLAIN', 'LOGIN'], self::ehlo('mx', 'AUTH', 'AUTH PLAIN', 'AUTH LOGIN')->authMechanisms());
    }

    #[Test]
    public function aServerThatSendsNoSizeGivesNoLimit(): void
    {
        self::assertNull(self::ehlo('mx', 'PIPELINING')->sizeLimit());
        self::assertFalse(self::ehlo('mx', 'PIPELINING')->has('SIZE'));
    }

    private static function ehlo(string $greeting, string ...$keywords): Capabilities
    {
        return Capabilities::fromEhlo(new SmtpReply(250, [$greeting, ...array_values($keywords)]));
    }
}
