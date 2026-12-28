<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Conformance;

use KaririCode\Email\Exception\MailCode;
use KaririCode\Exception\ErrorCodeTable;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * MailCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-006).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function mailCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(MailCode::class);

        self::assertSame('MAIL', $table->prefix);
        self::assertSame([3900, 3999], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/email |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/email');
        self::assertMatchesRegularExpression('/\A\| 3900–3999 \| MAIL \| kariricode\/email \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function theManifestDeclaresTheBlockOfTheTable(): void
    {
        $block = MailCode::block();
        $manifest = (string) file_get_contents(__DIR__ . '/../../composer.json');

        self::assertStringContainsString('"error-code-range": "' . MailCode::prefix() . " {$block->first}–{$block->last}\"", $manifest);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'the message and its parts' => [3900, 3919],
            'the settings of a transport' => [3920, 3929],
            'the SMTP dialog' => [3930, 3939],
            'the connection' => [3940, 3949],
            'the outcome of a delivery' => [3950, 3999],
        ];

        foreach (MailCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
