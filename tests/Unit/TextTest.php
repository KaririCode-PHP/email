<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit;

use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Text::class)]
final class TextTest extends TestCase
{
    #[Test]
    public function utf8IsCheckedByteByByte(): void
    {
        self::assertTrue(Text::isUtf8(''));
        self::assertTrue(Text::isUtf8("multi\nline, ação"));
        self::assertFalse(Text::isUtf8("\xC3\x28"));
        self::assertFalse(Text::isUtf8("ok\xFF"));
    }

    #[Test]
    public function aLineHoldsNoControlCharacter(): void
    {
        self::assertTrue(Text::isLine(''));
        self::assertTrue(Text::isLine('Pedido nº 42 ~ ok'));
        self::assertFalse(Text::isLine("a\nb"));
        self::assertFalse(Text::isLine("a\rb"));
        self::assertFalse(Text::isLine("a\x00"));
        self::assertFalse(Text::isLine("\x1F"));
        self::assertFalse(Text::isLine("\x7F"));
        self::assertFalse(Text::isLine("\xC3\x28"));
    }

    #[Test]
    public function printableAsciiIsSpaceToTilde(): void
    {
        self::assertTrue(Text::isPrintableAscii(''));
        self::assertTrue(Text::isPrintableAscii(' !~'));
        self::assertFalse(Text::isPrintableAscii("\t"));
        self::assertFalse(Text::isPrintableAscii("\x7F"));
        self::assertFalse(Text::isPrintableAscii('ç'));
    }
}
