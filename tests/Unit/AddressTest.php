<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit;

use KaririCode\Email\Address;
use KaririCode\Email\Exception\InvalidAddressException;
use KaririCode\Email\Exception\InvalidDisplayNameException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Address::class)]
#[UsesClass(Text::class)]
final class AddressTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function validAddresses(): iterable
    {
        yield 'plain' => ['ana@example.org'];
        yield 'dots, plus and apostrophe' => ["o'neil.ana+news@example.org"];
        yield 'every atext sign' => ["!#$%&'*+-/=?^_`{|}~@example.org"];
        yield 'one-label domain' => ['dev@localhost'];
        yield 'hyphen inside a label' => ['a@mail-1.example-domain.org'];
        yield 'A-label' => ['ana@xn--caf-dma.example'];
        yield 'digits only' => ['1@2.3'];
        yield 'local part of 64' => [str_repeat('a', 64) . '@example.org'];
        yield 'domain of 252' => ['a@' . implode('.', [str_repeat('b', 63), str_repeat('c', 63), str_repeat('d', 63), str_repeat('e', 60)])];
        yield 'label of 63' => ['a@' . str_repeat('x', 63) . '.org'];
    }

    #[Test]
    #[DataProvider('validAddresses')]
    public function aValidAddressIsKeptAsWritten(string $address): void
    {
        self::assertSame($address, new Address($address)->address);
        self::assertNull(new Address($address)->name);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAddresses(): iterable
    {
        yield 'empty' => [''];
        yield 'no at' => ['ana.example.org'];
        yield 'two ats' => ['ana@@example.org'];
        yield 'at in the local part' => ['a@na@example.org'];
        yield 'empty local part' => ['@example.org'];
        yield 'empty domain' => ['ana@'];
        yield 'leading dot' => ['.ana@example.org'];
        yield 'trailing dot' => ['ana.@example.org'];
        yield 'double dot' => ['a..na@example.org'];
        yield 'space' => ['ana souza@example.org'];
        yield 'quoted local part' => ['"ana"@example.org'];
        yield 'UTF-8 local part' => ['joão@example.org'];
        yield 'UTF-8 domain' => ['ana@café.example'];
        yield 'label starts with a hyphen' => ['ana@-example.org'];
        yield 'label ends with a hyphen' => ['ana@example-.org'];
        yield 'empty label' => ['ana@example..org'];
        yield 'trailing dot in the domain' => ['ana@example.org.'];
        yield 'address literal' => ['ana@[192.0.2.1]'];
        yield 'underscore in the domain' => ['ana@ex_ample.org'];
        yield 'CRLF' => ["ana@example.org\r\nBcc: x@example.org"];
        yield 'line feed at the end' => ["ana@example.org\n"];
        yield 'local part of 65' => [str_repeat('a', 65) . '@example.org'];
        yield 'domain of 253' => ['a@' . implode('.', [str_repeat('b', 63), str_repeat('c', 63), str_repeat('d', 63), str_repeat('e', 61)])];
        yield 'address of 255' => [str_repeat('a', 64) . '@' . implode('.', [str_repeat('b', 63), str_repeat('c', 63), str_repeat('d', 62)])];
        yield 'label of 64' => ['a@' . str_repeat('x', 64) . '.org'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidAddresses')]
    public function anInvalidAddressIsRefused(string $address): void
    {
        try {
            new Address($address);
            self::fail('accepted');
        } catch (InvalidMessageException $exception) {
            self::assertSame(MailCode::InvalidAddress, $exception->errorCode);
            self::assertStringNotContainsString($address === '' ? '@@@' : $address, $exception->getMessage(), 'E-047: the message never quotes the address');
        }
    }

    #[Test]
    public function theLengthLimitsAreExact(): void
    {
        $domain = implode('.', [str_repeat('b', 63), str_repeat('c', 63), str_repeat('d', 61)]);
        self::assertSame(254, strlen(new Address(str_repeat('a', 64) . '@' . $domain)->address));

        $this->expectExceptionObject(InvalidAddressException::malformed());
        new Address(str_repeat('a', 64) . '@' . $domain . 'd');
    }

    #[Test]
    public function aDisplayNameIsAnyLineOfUtf8(): void
    {
        $address = new Address('ana@example.org', 'Ana Souza, "a única"');

        self::assertSame('Ana Souza, "a única"', $address->name);
        self::assertSame('', new Address('ana@example.org', '')->name);
        self::assertSame(str_repeat('n', 256), new Address('ana@example.org', str_repeat('n', 256))->name);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'line feed' => ["Ana\nBcc: x@example.org"];
        yield 'carriage return' => ["Ana\r"];
        yield 'NUL' => ["Ana\0"];
        yield 'tab' => ["Ana\tSouza"];
        yield 'DEL' => ["Ana\x7F"];
        yield 'invalid UTF-8' => ["Ana \xC3\x28"];
        yield 'over 256 bytes' => [str_repeat('n', 257)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidNames')]
    public function aDisplayNameWithAControlCharacterOrBadUtf8IsRefused(string $name): void
    {
        $this->expectExceptionObject(InvalidDisplayNameException::malformed());

        new Address('ana@example.org', $name);
    }

    #[Test]
    public function theDomainIsThePartAfterTheAt(): void
    {
        self::assertSame('Example.ORG', new Address('ana.souza@Example.ORG')->domain());
        self::assertSame('localhost', new Address('dev@localhost')->domain());
    }

    #[Test]
    public function twoAddressesNameTheSameMailboxWhenOnlyTheDomainCaseDiffers(): void
    {
        $address = new Address('Ana@Example.ORG', 'Ana');

        self::assertSame('Ana@example.org', $address->key());
        self::assertTrue($address->sameMailbox(new Address('Ana@example.org')));
        self::assertFalse($address->sameMailbox(new Address('ana@example.org')), 'the local part is case-sensitive (RFC 5321 §2.4)');
        self::assertFalse($address->sameMailbox(new Address('Ana@example.net')));
    }
}
