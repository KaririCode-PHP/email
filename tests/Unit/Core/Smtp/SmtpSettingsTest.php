<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use KaririCode\Email\Core\Smtp\Encryption;
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Exception\InvalidCaFileException;
use KaririCode\Email\Exception\InvalidHostException;
use KaririCode\Email\Exception\InvalidLocalDomainException;
use KaririCode\Email\Exception\InvalidPortException;
use KaririCode\Email\Exception\InvalidTimeoutException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\PlaintextAuthenticationException;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpSettings::class)]
#[UsesClass(SmtpCredentials::class)]
#[UsesClass(Text::class)]
final class SmtpSettingsTest extends TestCase
{
    #[Test]
    public function theDefaultsAreSubmissionWithStartTls(): void
    {
        $settings = new SmtpSettings('smtp.example.org');

        self::assertSame('smtp.example.org', $settings->host);
        self::assertSame(587, $settings->port);
        self::assertSame(Encryption::StartTls, $settings->encryption);
        self::assertNull($settings->credentials);
        self::assertSame(30.0, $settings->timeoutSeconds);
        self::assertSame('localhost', $settings->localDomain);
        self::assertNull($settings->caFile);
    }

    #[Test]
    public function theFactoriesNameTheThreeUsualSetups(): void
    {
        $credentials = SmtpCredentials::password('ana', 'secret');

        $submission = SmtpSettings::submission('smtp.example.org', $credentials);
        self::assertSame([587, Encryption::StartTls], [$submission->port, $submission->encryption]);
        self::assertSame($credentials, $submission->credentials);
        self::assertSame(2525, SmtpSettings::submission('smtp.example.org', $credentials, 2525)->port);

        $implicit = SmtpSettings::implicitTls('smtp.example.org', $credentials);
        self::assertSame([465, Encryption::Implicit], [$implicit->port, $implicit->encryption]);
        self::assertSame($credentials, $implicit->credentials);
        self::assertSame(4650, SmtpSettings::implicitTls('smtp.example.org', $credentials, 4650)->port);

        $plain = SmtpSettings::unencrypted();
        self::assertSame(['127.0.0.1', 25, Encryption::None, null], [$plain->host, $plain->port, $plain->encryption, $plain->credentials]);
        self::assertSame(['mailpit', 1025], [SmtpSettings::unencrypted('mailpit', 1025)->host, SmtpSettings::unencrypted('mailpit', 1025)->port]);
    }

    /** @return iterable<string, array{string}> */
    public static function validHosts(): iterable
    {
        yield 'a name' => ['smtp.example.org'];
        yield 'one label' => ['mailpit'];
        yield 'hyphens inside' => ['smtp-1.my-host.example'];
        yield 'IPv4' => ['192.0.2.10'];
        yield 'IPv6' => ['2001:db8::1'];
        yield 'a label of 63' => [str_repeat('a', 63) . '.org'];
        yield 'a name of 253' => [implode('.', array_fill(0, 3, str_repeat('a', 63))) . '.' . str_repeat('b', 61)];
    }

    #[Test]
    #[DataProvider('validHosts')]
    public function aHostIsANameOrAnAddress(string $host): void
    {
        self::assertSame($host, new SmtpSettings($host)->host);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidHosts(): iterable
    {
        yield 'empty' => [''];
        yield 'a space' => ['smtp example.org'];
        yield 'a leading hyphen' => ['-smtp.example.org'];
        yield 'a trailing hyphen' => ['smtp-.example.org'];
        yield 'an empty label' => ['smtp..example.org'];
        yield 'a trailing dot' => ['smtp.example.org.'];
        yield 'a label of 64' => [str_repeat('a', 64) . '.org'];
        yield 'a name of 254' => [implode('.', array_fill(0, 3, str_repeat('a', 63))) . '.' . str_repeat('b', 62)];
        yield 'a URL' => ['smtp://example.org'];
        yield 'a port' => ['example.org:25'];
        yield 'IPv6 in brackets' => ['[::1]'];
        yield 'a line feed' => ["example.org\n"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidHosts')]
    public function anythingElseIsRefused(string $host): void
    {
        $this->expectExceptionObject(InvalidHostException::malformed());

        new SmtpSettings($host);
    }

    #[Test]
    public function thePortIsFrom1To65535(): void
    {
        self::assertSame(1, new SmtpSettings('h', 1)->port);
        self::assertSame(65535, new SmtpSettings('h', 65535)->port);

        foreach ([0, 65536, -25] as $port) {
            try {
                new SmtpSettings('h', $port);
                self::fail("port {$port} accepted");
            } catch (MailConfigurationException $exception) {
                self::assertEquals(InvalidPortException::outOfRange(), $exception);
            }
        }
    }

    #[Test]
    public function theTimeoutIsMoreThanZeroAndAtMostTenMinutes(): void
    {
        self::assertSame(0.001, new SmtpSettings('h', timeoutSeconds: 0.001)->timeoutSeconds);
        self::assertSame(600.0, new SmtpSettings('h', timeoutSeconds: 600.0)->timeoutSeconds);

        foreach ([0.0, -1.0, 600.001, NAN, INF] as $timeout) {
            try {
                new SmtpSettings('h', timeoutSeconds: $timeout);
                self::fail("timeout {$timeout} accepted");
            } catch (MailConfigurationException $exception) {
                self::assertEquals(InvalidTimeoutException::outOfRange(), $exception);
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function localDomains(): iterable
    {
        yield 'a name' => ['client.example.org'];
        yield 'an IPv4 literal' => ['[192.0.2.1]'];
        yield 'an IPv6 literal' => ['[IPv6:2001:db8::1]'];
        yield 'IPv6 without its tag' => ['[2001:db8::1]'];
        yield 'a bare address' => ['192.0.2.1'];
        yield 'a name of 253' => [implode('.', array_fill(0, 3, str_repeat('a', 63))) . '.' . str_repeat('b', 61)];
    }

    #[Test]
    #[DataProvider('localDomains')]
    public function theLocalDomainIsANameOrAnAddressLiteral(string $domain): void
    {
        self::assertSame($domain, new SmtpSettings('h', localDomain: $domain)->localDomain);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidLocalDomains(): iterable
    {
        yield 'a bad literal' => ['[999.0.0.1]'];
        yield 'a space' => ['client example'];
        yield 'empty' => [''];
        yield 'a command after it' => ["client\r\nMAIL FROM:<x@y>"];
        yield 'a name of 254' => [implode('.', array_fill(0, 3, str_repeat('a', 63))) . '.' . str_repeat('b', 62)];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalidLocalDomains')]
    public function aLocalDomainThatCouldCarryACommandIsRefused(string $domain): void
    {
        $this->expectExceptionObject(InvalidLocalDomainException::malformed());

        new SmtpSettings('h', localDomain: $domain);
    }

    /** @return iterable<string, array{string}> */
    public static function loopbacks(): iterable
    {
        yield 'localhost' => ['localhost'];
        yield 'LOCALHOST' => ['LOCALHOST'];
        yield '127.0.0.1' => ['127.0.0.1'];
        yield '127.1.2.3' => ['127.1.2.3'];
        yield '::1' => ['::1'];
    }

    #[Test]
    #[DataProvider('loopbacks')]
    public function credentialsMayStayOnThisMachineWithoutTls(string $host): void
    {
        $settings = new SmtpSettings($host, 25, Encryption::None, SmtpCredentials::password('ana', 'secret'));

        self::assertTrue($settings->isLoopback());
        self::assertNotNull($settings->credentials);
    }

    /** @return iterable<string, array{string}> */
    public static function otherMachines(): iterable
    {
        yield '128.0.0.1' => ['128.0.0.1'];
        yield 'localhost.example.org' => ['localhost.example.org'];
        yield '10.0.0.1' => ['10.0.0.1'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('otherMachines')]
    public function credentialsGoInTheClearOnlyToThisMachine(string $host): void
    {
        self::assertFalse(new SmtpSettings($host, 25, Encryption::None)->isLoopback());

        $this->expectExceptionObject(PlaintextAuthenticationException::withoutTls());

        new SmtpSettings($host, 25, Encryption::None, SmtpCredentials::password('ana', 'secret'));
    }

    #[Test]
    public function credentialsOverTlsGoToAnyHost(): void
    {
        $credentials = SmtpCredentials::password('ana', 'secret');

        self::assertSame($credentials, new SmtpSettings('smtp.example.org', 587, Encryption::StartTls, $credentials)->credentials);
        self::assertSame($credentials, new SmtpSettings('smtp.example.org', 465, Encryption::Implicit, $credentials)->credentials);
    }

    #[Test]
    public function aCaFileIsAPathOnOneLine(): void
    {
        self::assertSame('/etc/ssl/ca.pem', new SmtpSettings('h', caFile: '/etc/ssl/ca.pem')->caFile);

        foreach (['', "/etc/ssl/ca.pem\n"] as $caFile) {
            try {
                new SmtpSettings('h', caFile: $caFile);
                self::fail('accepted');
            } catch (MailConfigurationException $exception) {
                self::assertEquals(InvalidCaFileException::malformed(), $exception);
            }
        }
    }

    #[Test]
    public function theAuthorityPutsAnIpv6HostInBrackets(): void
    {
        self::assertSame('smtp.example.org:587', new SmtpSettings('smtp.example.org')->authority());
        self::assertSame('192.0.2.1:25', new SmtpSettings('192.0.2.1', 25)->authority());
        self::assertSame('[2001:db8::1]:465', new SmtpSettings('2001:db8::1', 465)->authority());
    }
}
