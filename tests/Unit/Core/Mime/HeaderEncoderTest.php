<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Mime;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Mime\HeaderEncoder;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HeaderEncoder::class)]
#[UsesClass(Address::class)]
#[UsesClass(Text::class)]
final class HeaderEncoderTest extends TestCase
{
    #[Test]
    public function plainAsciiTextStaysAsItIs(): void
    {
        self::assertSame('Subject: Your order 42', HeaderEncoder::unstructured('Subject', 'Your order 42'));
        self::assertSame('Subject: ', HeaderEncoder::unstructured('Subject', ''));
    }

    /** @return iterable<string, array{string}> */
    public static function textThatMustBeEncoded(): iterable
    {
        yield 'outside ASCII' => ['Pedido nº 42'];
        yield 'what looks like an encoded word' => ['=?UTF-8?B?eA==?='];
        yield 'a word too long to fold' => [str_repeat('x', 70)];
    }

    #[Test]
    #[DataProvider('textThatMustBeEncoded')]
    public function textAPlainFieldCannotCarryBecomesEncodedWords(string $text): void
    {
        $field = HeaderEncoder::unstructured('Subject', $text);

        self::assertStringStartsWith('Subject: =?UTF-8?B?', $field);
        self::assertSame($text, iconv_mime_decode($field, ICONV_MIME_DECODE_STRICT, 'UTF-8') === false ? '' : substr((string) iconv_mime_decode($field, 0, 'UTF-8'), 9));
    }

    #[Test]
    public function aLongWordThatStillFitsStaysPlain(): void
    {
        $word = str_repeat('x', 69);

        self::assertSame('Subject: ' . $word, HeaderEncoder::unstructured('Subject', $word));
        self::assertStringStartsWith('Subject: =?', HeaderEncoder::unstructured('Subject', $word . 'x'));
    }

    #[Test]
    public function encodedWordsCarry42BytesEachAndNeverSplitACharacter(): void
    {
        $text = str_repeat('ação ', 20);
        $words = explode(' ', HeaderEncoder::encodedWords($text));

        $decoded = '';

        foreach ($words as $word) {
            self::assertMatchesRegularExpression('/\A=\?UTF-8\?B\?[A-Za-z0-9+\/=]+\?=\z/', $word);
            self::assertLessThanOrEqual(68, strlen($word));
            $bytes = base64_decode(substr($word, 10, -2), true);
            self::assertIsString($bytes);
            self::assertLessThanOrEqual(42, strlen($bytes));
            self::assertTrue(mb_check_encoding($bytes, 'UTF-8'), 'a split character');
            $decoded .= $bytes;
        }

        self::assertSame($text, $decoded);
        self::assertSame('=?UTF-8?B?' . base64_encode(str_repeat('a', 42)) . '?= =?UTF-8?B?YQ==?=', HeaderEncoder::encodedWords(str_repeat('a', 43)));
        self::assertSame('=?UTF-8?B?' . base64_encode(str_repeat('a', 42)) . '?=', HeaderEncoder::encodedWords(str_repeat('a', 42)));
        self::assertSame('', HeaderEncoder::encodedWords(''));
    }

    #[Test]
    public function anAddedFieldKeepsItsAsciiAndEncodesTheRest(): void
    {
        self::assertSame('X-Campaign: winter =?x?=', HeaderEncoder::custom('X-Campaign', 'winter =?x?='));
        self::assertSame('X-Note: =?UTF-8?B?QcOnw6Nv?=', HeaderEncoder::custom('X-Note', 'Ação'));
    }

    /** @return iterable<string, array{Address, string}> */
    public static function mailboxes(): iterable
    {
        yield 'an address alone' => [new Address('ana@example.net'), 'ana@example.net'];
        yield 'atoms' => [new Address('ana@example.net', 'Ana Souza'), 'Ana Souza <ana@example.net>'];
        yield 'specials' => [new Address('bia@example.net', 'Souza, Bia "B"'), '"Souza, Bia \"B\"" <bia@example.net>'];
        yield 'a backslash' => [new Address('c@example.net', 'C\D'), '"C\\\D" <c@example.net>'];
        yield 'two spaces' => [new Address('c@example.net', 'A  B'), '"A  B" <c@example.net>'];
        yield 'an encoded-word lookalike' => [new Address('c@example.net', '=?x?='), '"=?x?=" <c@example.net>'];
        yield 'outside ASCII' => [new Address('jo@example.net', 'João'), '=?UTF-8?B?Sm/Do28=?= <jo@example.net>'];
    }

    #[Test]
    #[DataProvider('mailboxes')]
    public function aMailboxQuotesOrEncodesItsName(Address $address, string $expected): void
    {
        self::assertSame($expected, HeaderEncoder::mailbox($address));
    }

    #[Test]
    public function aListOfMailboxesIsCommaSeparatedAndFolded(): void
    {
        $addresses = array_map(static fn(int $n): Address => new Address("user{$n}@example.net", "User {$n}"), range(1, 5));
        $field = HeaderEncoder::mailboxes('To', $addresses);

        self::assertSame(
            "To: User 1 <user1@example.net>, User 2 <user2@example.net>, User 3\r\n"
            . " <user3@example.net>, User 4 <user4@example.net>, User 5 <user5@example.net>",
            $field,
        );
        self::assertSame('Cc: a@b', HeaderEncoder::mailboxes('Cc', [new Address('a@b')]));
    }

    /** @return iterable<string, array{string, string}> */
    public static function parameters(): iterable
    {
        yield 'ASCII' => ['report.pdf', 'filename="report.pdf"'];
        yield 'quotes and backslashes' => ['a "b" \c.txt', 'filename="a \"b\" \\\c.txt"'];
        yield 'outside ASCII' => ['nota nº 42.pdf', "filename*=UTF-8''nota%20n%C2%BA%2042.pdf"];
        yield 'attribute characters stay' => ["ç!#$&+-.^_`|~*'%", "filename*=UTF-8''%C3%A7!#$&+-.^_`|~%2A%27%25"];
    }

    #[Test]
    #[DataProvider('parameters')]
    public function aParameterIsQuotedOrWrittenAsRfc2231(string $value, string $expected): void
    {
        self::assertSame($expected, HeaderEncoder::parameter('filename', $value));
    }

    #[Test]
    public function aShortLineIsNotFolded(): void
    {
        $line = 'Subject: ' . str_repeat('x', 69);

        self::assertSame(78, strlen($line));
        self::assertSame($line, HeaderEncoder::fold($line));
    }

    #[Test]
    public function aLongLineFoldsAtTheLastSpaceThatKeepsItTo78Characters(): void
    {
        $line = 'Subject: ' . str_repeat('word ', 30) . 'end';
        $folded = HeaderEncoder::fold($line);
        $lines = explode("\r\n", $folded);

        self::assertSame($line, str_replace("\r\n", '', $folded));
        self::assertCount(3, $lines);
        self::assertSame(['Subject:' . str_repeat(' word', 14), str_repeat(' word', 15), ' word end'], $lines);

        foreach ($lines as $index => $part) {
            self::assertLessThanOrEqual(78, strlen($part));
            self::assertSame($index > 0, str_starts_with($part, ' '));
        }
    }

    #[Test]
    public function aLineOf78CharactersStaysAndOneOf79Folds(): void
    {
        $fits = 'X: ' . str_repeat('a', 73) . ' b';
        $over = 'X: ' . str_repeat('a', 74) . ' b';

        self::assertSame([78, 79], [strlen($fits), strlen($over)]);
        self::assertSame($fits, HeaderEncoder::fold($fits));
        self::assertSame('X: ' . str_repeat('a', 74) . "\r\n b", HeaderEncoder::fold($over));
    }

    #[Test]
    public function aWordLongerThanALineIsNeverBroken(): void
    {
        $word = str_repeat('y', 100);

        self::assertSame('X-Id: ' . $word . "\r\n end", HeaderEncoder::fold('X-Id: ' . $word . ' end'));
        self::assertSame('X-Id: ' . $word, HeaderEncoder::fold('X-Id: ' . $word));
        self::assertSame("X-Id: a\r\n " . str_repeat('y', 77), HeaderEncoder::fold('X-Id: a ' . str_repeat('y', 77)), 'a word that fits a line of its own still folds');
        self::assertSame('X-Id: a ' . str_repeat('y', 78), HeaderEncoder::fold('X-Id: a ' . str_repeat('y', 78)));
    }

    #[Test]
    public function aRunOfSpacesStaysOnItsLine(): void
    {
        $line = 'Subject: ' . str_repeat('a', 60) . '      ' . str_repeat('b', 20);

        self::assertSame('Subject: ' . str_repeat('a', 60) . "     \r\n " . str_repeat('b', 20), HeaderEncoder::fold($line));
    }

    #[Test]
    public function theLineLengthIs78(): void
    {
        self::assertSame(78, HeaderEncoder::LINE);
    }
}
