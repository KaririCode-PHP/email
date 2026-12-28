<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit;

use KaririCode\Email\Attachment;
use KaririCode\Email\Exception\InvalidContentIdException;
use KaririCode\Email\Exception\InvalidContentTypeException;
use KaririCode\Email\Exception\InvalidFilenameException;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Attachment::class)]
#[UsesClass(Text::class)]
final class AttachmentTest extends TestCase
{
    #[Test]
    public function aFileKeepsItsBytesNameAndLowerCaseType(): void
    {
        $file = Attachment::file("%PDF-1.7\0\xFF", 'relatório 2026.pdf', 'Application/PDF');

        self::assertSame("%PDF-1.7\0\xFF", $file->content);
        self::assertSame('relatório 2026.pdf', $file->filename);
        self::assertSame('application/pdf', $file->contentType);
        self::assertNull($file->contentId);
        self::assertFalse($file->isInline());
        self::assertSame('application/octet-stream', Attachment::file('', 'data.bin')->contentType);
    }

    #[Test]
    public function anInlinePartHasAContentIdAndAnOptionalName(): void
    {
        $logo = Attachment::inline('png', 'logo.v2@example.org', 'image/PNG');

        self::assertSame('logo.v2@example.org', $logo->contentId);
        self::assertNull($logo->filename);
        self::assertSame('image/png', $logo->contentType);
        self::assertTrue($logo->isInline());
        self::assertSame('logo.png', Attachment::inline('png', 'a@b', 'image/png', 'logo.png')->filename);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidFilenames(): iterable
    {
        yield 'empty' => [''];
        yield 'dot' => ['.'];
        yield 'dot dot' => ['..'];
        yield 'slash' => ['../../etc/passwd'];
        yield 'backslash' => ['..\\boot.ini'];
        yield 'line feed' => ["a\nb.txt"];
        yield 'NUL' => ["a\0.txt"];
        yield 'invalid UTF-8' => ["a\xFF.txt"];
        yield 'over 255 bytes' => [str_repeat('a', 252) . '.txt'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidFilenames')]
    public function anUnsafeFilenameIsRefused(string $filename): void
    {
        $this->expectExceptionObject(InvalidFilenameException::malformed());

        Attachment::file('x', $filename);
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidFilenames')]
    public function anUnsafeFilenameIsRefusedForAnInlinePartToo(string $filename): void
    {
        $this->expectExceptionObject(InvalidFilenameException::malformed());

        Attachment::inline('x', 'a@b', 'image/png', $filename);
    }

    #[Test]
    public function aFilenameOf255BytesAndDotsInsideAreAccepted(): void
    {
        self::assertSame(255, strlen((string) Attachment::file('x', str_repeat('a', 251) . '.txt')->filename));
        self::assertSame('.hidden', Attachment::file('x', '.hidden')->filename);
        self::assertSame('...', Attachment::file('x', '...')->filename);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidContentTypes(): iterable
    {
        yield 'empty' => [''];
        yield 'no subtype' => ['application'];
        yield 'empty subtype' => ['application/'];
        yield 'parameter' => ['text/plain; charset=utf-8'];
        yield 'two slashes' => ['a/b/c'];
        yield 'space' => ['image/ png'];
        yield 'line feed' => ["image/png\nX: y"];
        yield 'leading sign' => ['+image/png'];
        yield 'subtype over 127' => ['image/' . str_repeat('p', 128)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidContentTypes')]
    public function aContentTypeThatIsNotTypeSlashSubtypeIsRefused(string $contentType): void
    {
        $this->expectExceptionObject(InvalidContentTypeException::malformed());

        Attachment::file('x', 'x.bin', $contentType);
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidContentTypes')]
    public function anInlinePartChecksItsContentTypeToo(string $contentType): void
    {
        $this->expectExceptionObject(InvalidContentTypeException::malformed());

        Attachment::inline('x', 'a@b', $contentType);
    }

    #[Test]
    public function aContentTypeKeepsTheSignsRfc6838Allows(): void
    {
        self::assertSame('application/vnd.ms-excel.sheet.macroenabled.12', Attachment::file('x', 'x', 'application/vnd.ms-excel.sheet.macroEnabled.12')->contentType);
        self::assertSame('image/svg+xml', Attachment::file('x', 'x', 'image/svg+xml')->contentType);
        self::assertSame('a/' . str_repeat('b', 127), Attachment::file('x', 'x', 'a/' . str_repeat('b', 127))->contentType);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidContentIds(): iterable
    {
        yield 'no at' => ['logo'];
        yield 'empty' => [''];
        yield 'angle brackets' => ['<logo@example.org>'];
        yield 'space' => ['lo go@example.org'];
        yield 'two ats' => ['a@b@c'];
        yield 'empty right' => ['logo@'];
        yield 'line feed' => ["logo@example.org\n"];
        yield 'over 250' => [str_repeat('l', 240) . '@example.org'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidContentIds')]
    public function aContentIdThatIsNotAMessageIdIsRefused(string $contentId): void
    {
        $this->expectExceptionObject(InvalidContentIdException::malformed());

        Attachment::inline('x', $contentId, 'image/png');
    }

    #[Test]
    public function aContentIdOf250IsAccepted(): void
    {
        $contentId = str_repeat('l', 238) . '@example.org';

        self::assertSame(250, strlen($contentId));
        self::assertSame($contentId, Attachment::inline('x', $contentId, 'image/png')->contentId);
    }
}
