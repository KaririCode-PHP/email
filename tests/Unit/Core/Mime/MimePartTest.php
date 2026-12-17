<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Mime;

use KaririCode\Email\Core\Mime\MimePart;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(MimePart::class)]
final class MimePartTest extends TestCase
{
    #[Test]
    public function aLeafIsItsHeadersAnEmptyLineAndItsBody(): void
    {
        $part = MimePart::leaf(['Content-Type: text/plain', 'X-A: b'], "one\r\ntwo");

        self::assertSame("Content-Type: text/plain\r\nX-A: b\r\n\r\none\r\ntwo", $part->render());
        self::assertSame([], $part->parts);
        self::assertSame('', $part->boundary);
    }

    #[Test]
    public function aMultipartPutsEachPartBetweenBoundaries(): void
    {
        $inner = MimePart::multipart('alternative', 'in', [MimePart::leaf(['A: 1'], 'a'), MimePart::leaf(['B: 2'], 'b')]);
        $outer = MimePart::multipart('mixed', 'out', [$inner, MimePart::leaf(['C: 3'], 'c')]);

        self::assertSame(
            "Content-Type: multipart/mixed; boundary=\"out\"\r\n\r\n"
            . "--out\r\n"
            . "Content-Type: multipart/alternative; boundary=\"in\"\r\n\r\n"
            . "--in\r\nA: 1\r\n\r\na\r\n"
            . "--in\r\nB: 2\r\n\r\nb\r\n"
            . "--in--\r\n"
            . "--out\r\nC: 3\r\n\r\nc\r\n"
            . '--out--',
            $outer->render(),
        );
        self::assertSame('out', $outer->boundary);
        self::assertSame('', $outer->body);
    }
}
