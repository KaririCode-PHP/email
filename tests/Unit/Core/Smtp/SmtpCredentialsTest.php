<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use Exception;
use KaririCode\Email\Core\Smtp\AuthMechanism;
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Exception\InvalidCredentialsException;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\NoCommonMechanismException;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpCredentials::class)]
#[UsesClass(Text::class)]
final class SmtpCredentialsTest extends TestCase
{
    private const string SECRET = 'correct horse battery staple';

    #[Test]
    public function aPasswordGoesWithPlainOrLogin(): void
    {
        $credentials = SmtpCredentials::password('ana@example.org', self::SECRET);

        self::assertSame('ana@example.org', $credentials->username);
        self::assertSame([AuthMechanism::Plain, AuthMechanism::Login], $credentials->mechanisms());
        self::assertSame([base64_encode("\0ana@example.org\0" . self::SECRET)], $credentials->responses(AuthMechanism::Plain));
        self::assertSame([base64_encode('ana@example.org'), base64_encode(self::SECRET)], $credentials->responses(AuthMechanism::Login));
    }

    #[Test]
    public function aTokenGoesWithXoauth2Alone(): void
    {
        $credentials = SmtpCredentials::oauth2('ana@example.org', 'ya29.token');

        self::assertSame([AuthMechanism::XOAuth2], $credentials->mechanisms());
        self::assertSame([base64_encode("user=ana@example.org\x01auth=Bearer ya29.token\x01\x01")], $credentials->responses(AuthMechanism::XOAuth2));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aPasswordIsNeverSentAsAToken(): void
    {
        $this->expectExceptionObject(NoCommonMechanismException::withServer());

        SmtpCredentials::password('ana', self::SECRET)->responses(AuthMechanism::XOAuth2);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aTokenIsNeverSentAsAPassword(): void
    {
        $this->expectExceptionObject(NoCommonMechanismException::withServer());

        SmtpCredentials::oauth2('ana', 'token')->responses(AuthMechanism::Plain);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalid(): iterable
    {
        yield 'no username' => ['', 'secret'];
        yield 'no secret' => ['ana', ''];
        yield 'a line feed in the username' => ["ana\nRCPT TO:<x@y>", 'secret'];
        yield 'a carriage return in the secret' => ['ana', "sec\rret"];
        yield 'a NUL in the secret' => ['ana', "sec\0ret"];
        yield 'invalid UTF-8' => ["an\xFFa", 'secret'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('invalid')]
    public function emptyOrMultilineCredentialsAreRefused(string $username, string $secret): void
    {
        foreach ([SmtpCredentials::password(...), SmtpCredentials::oauth2(...)] as $factory) {
            try {
                $factory($username, $secret);
                self::fail('accepted');
            } catch (MailConfigurationException $exception) {
                self::assertEquals(InvalidCredentialsException::malformed(), $exception);
            }
        }
    }

    #[Test]
    public function theSecretStaysOutOfDumpsAndTraces(): void
    {
        $credentials = SmtpCredentials::password('ana', self::SECRET);

        self::assertStringNotContainsString(self::SECRET, print_r($credentials, true));
        self::assertStringNotContainsString(self::SECRET, var_export($credentials, true));
        ob_start();
        var_dump($credentials);
        self::assertStringNotContainsString(self::SECRET, (string) ob_get_clean());

        try {
            SmtpCredentials::password("bad\nname", self::SECRET);
            self::fail('accepted');
        } catch (MailConfigurationException $exception) {
            self::assertStringNotContainsString(self::SECRET, $exception->getTraceAsString());
            self::assertStringNotContainsString(self::SECRET, print_r($exception->getTrace(), true));
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function credentialsCannotBeSerialized(): void
    {
        $this->expectException(Exception::class);

        serialize(SmtpCredentials::password('ana', self::SECRET));
    }
}
