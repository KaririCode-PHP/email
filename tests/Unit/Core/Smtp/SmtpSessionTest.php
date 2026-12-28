<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Smtp;

use Exception;
use KaririCode\Email\Address;
use KaririCode\Email\Core\Smtp\Capabilities;
use KaririCode\Email\Core\Smtp\Encryption;
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Smtp\SmtpSession;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\ConnectionLostException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\GreetingRefusedException;
use KaririCode\Email\Exception\InconsistentReplyException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MalformedReplyException;
use KaririCode\Email\Exception\ReplyTooLongException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\Exception\TlsFailedException;
use KaririCode\Email\Exception\UnexpectedReplyException;
use KaririCode\Email\Tests\Support\ScriptedConnection;
use KaririCode\Email\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

#[CoversClass(SmtpSession::class)]
#[UsesClass(Address::class)]
#[UsesClass(Capabilities::class)]
#[UsesClass(SmtpCredentials::class)]
#[UsesClass(SmtpReply::class)]
#[UsesClass(SmtpSettings::class)]
#[UsesClass(Text::class)]
final class SmtpSessionTest extends TestCase
{
    private const string GREETING = '220 mx.example.org ESMTP';

    private const array EHLO_BEFORE_TLS = ['250-mx.example.org', '250-STARTTLS', '250 SIZE 1000000'];

    private const array EHLO_AFTER_TLS = ['250-mx.example.org', '250-SIZE 1000000', '250 AUTH PLAIN LOGIN XOAUTH2'];

    // The session opened: greeting, EHLO, STARTTLS, EHLO, AUTH.

    #[Test]
    public function theSessionUpgradesToTlsBeforeItAuthenticates(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 2.0.0 Ready', ...self::EHLO_AFTER_TLS, '235 2.7.0 Accepted']);
        $capabilities = new SmtpSession($connection, self::submission())->open();

        self::assertSame('EHLO client.example.org|STARTTLS|EHLO client.example.org|AUTH PLAIN ' . base64_encode("\0ana\0secret"), $connection->commands());
        self::assertSame(1, $connection->tlsStarts);
        self::assertSame(0, $connection->remaining());
        self::assertSame(['PLAIN', 'LOGIN', 'XOAUTH2'], $capabilities->authMechanisms(), 'the capabilities after TLS');
        self::assertSame(1_000_000, $capabilities->sizeLimit());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aServerThatDoesNotOfferStartTlsIsLeftBeforeTheCredentials(): void
    {
        $connection = self::script([self::GREETING, '250-mx.example.org', '250 AUTH PLAIN']);

        try {
            new SmtpSession($connection, self::submission())->open();
            self::fail('opened');
        } catch (ConnectionFailedException $exception) {
            self::assertSame(MailCode::StartTlsUnavailable, $exception->errorCode);
        }

        self::assertSame('EHLO client.example.org', $connection->commands());
        self::assertSame(0, $connection->tlsStarts);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailedHandshakeSendsNothingMore(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 2.0.0 Ready'], tlsFailure: TlsFailedException::handshake());

        try {
            new SmtpSession($connection, self::submission())->open();
            self::fail('opened');
        } catch (ConnectionFailedException $exception) {
            self::assertSame(MailCode::TlsFailed, $exception->errorCode);
        }

        self::assertSame('EHLO client.example.org|STARTTLS', $connection->commands());
    }

    /** @return iterable<string, array{list<string>, class-string<Throwable>, string}> */
    public static function refusalsWhileOpening(): iterable
    {
        yield 'the greeting' => [['554 5.7.1 No service'], ConnectionFailedException::class, '[MAIL_3943] The server refused the session with 554 5.7.1.'];
        yield 'EHLO, for good' => [[self::GREETING, '502 5.5.1 Unknown command'], DeliveryRejectedException::class, '[MAIL_3965] The server rejected EHLO with 502 5.5.1.'];
        yield 'EHLO, for now' => [[self::GREETING, '421 4.3.2 Shutting down'], DeliveryDeferredException::class, '[MAIL_3960] The server deferred EHLO with 421 4.3.2: try again later.'];
        yield 'STARTTLS, for now' => [[self::GREETING, ...self::EHLO_BEFORE_TLS, '454 4.7.0 TLS not available'], DeliveryDeferredException::class, '[MAIL_3960] The server deferred STARTTLS with 454 4.7.0: try again later.'];
        yield 'STARTTLS, with a code RFC 5321 does not allow' => [[self::GREETING, ...self::EHLO_BEFORE_TLS, '250 OK'], SmtpProtocolException::class, '[MAIL_3933] The server answered STARTTLS with 250, which RFC 5321 does not allow there.'];
    }

    /**
     * @param list<string>            $replies
     * @param class-string<Throwable> $class
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('refusalsWhileOpening')]
    public function aRefusalWhileOpeningSaysWhichStepFailed(array $replies, string $class, string $message): void
    {
        $this->expectException($class);
        $this->expectExceptionMessage($message);

        new SmtpSession(self::script($replies), self::submission())->open();
    }

    #[Test]
    public function theRefusedGreetingCarriesTheReply(): void
    {
        try {
            new SmtpSession(self::script(['554-5.7.1 No service', '554 for you']), self::submission())->open();
            self::fail('opened');
        } catch (GreetingRefusedException $exception) {
            self::assertNotNull($exception->reply);
            self::assertSame(['5.7.1 No service', 'for you'], $exception->reply->lines);
        }
    }

    #[Test]
    public function implicitTlsNeverSendsStartTls(): void
    {
        $settings = new SmtpSettings('smtp.example.org', 465, Encryption::Implicit, SmtpCredentials::password('ana', 'secret'), localDomain: 'client.example.org');
        $connection = self::script([self::GREETING, '250-mx.example.org', '250-STARTTLS', '250 AUTH PLAIN', '235 OK']);

        new SmtpSession($connection, $settings)->open();

        self::assertSame('EHLO client.example.org|AUTH PLAIN ' . base64_encode("\0ana\0secret"), $connection->commands());
        self::assertSame(0, $connection->tlsStarts);
    }

    #[Test]
    public function anUnencryptedSessionNeitherUpgradesNorAuthenticates(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS]);

        new SmtpSession($connection, SmtpSettings::unencrypted())->open();

        self::assertSame('EHLO localhost', $connection->commands());
        self::assertSame(0, $connection->tlsStarts);
    }

    #[Test]
    public function loginSendsTheUsernameThenThePassword(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', '250-mx', '250 AUTH LOGIN', '334 VXNlcm5hbWU6', '334 UGFzc3dvcmQ6', '235 OK']);

        new SmtpSession($connection, self::submission())->open();

        self::assertStringEndsWith('|AUTH LOGIN|' . base64_encode('ana') . '|' . base64_encode('secret'), $connection->commands());
    }

    #[Test]
    #[Group('fail-closed')]
    public function thePasswordIsNotSentWhenTheUsernameIsRefused(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', '250-mx', '250 AUTH LOGIN', '334 VXNlcm5hbWU6', '535 5.7.8 Bad user']);

        try {
            new SmtpSession($connection, self::submission())->open();
            self::fail('opened');
        } catch (AuthenticationFailedException $exception) {
            self::assertSame(535, $exception->reply->code);
        }

        self::assertStringEndsWith('|AUTH LOGIN|' . base64_encode('ana'), $connection->commands());
        self::assertStringNotContainsString(base64_encode('secret'), $connection->commands());
    }

    #[Test]
    public function aTokenGoesWithXoauth2(): void
    {
        $settings = SmtpSettings::submission('smtp.example.org', SmtpCredentials::oauth2('ana@example.org', 'ya29.token'));
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', ...self::EHLO_AFTER_TLS, '235 2.7.0 Accepted']);

        new SmtpSession($connection, $settings)->open();

        self::assertStringEndsWith('|AUTH XOAUTH2 ' . base64_encode("user=ana@example.org\x01auth=Bearer ya29.token\x01\x01"), $connection->commands());
    }

    #[Test]
    public function aRefusedTokenIsAnsweredWithAnEmptyLineToEndTheExchange(): void
    {
        $settings = SmtpSettings::submission('smtp.example.org', SmtpCredentials::oauth2('ana@example.org', 'ya29.token'));
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', ...self::EHLO_AFTER_TLS, '334 eyJzdGF0dXMiOiI0MDEifQ==', '535 5.7.8 Username and Password not accepted']);

        try {
            new SmtpSession($connection, $settings)->open();
            self::fail('opened');
        } catch (AuthenticationFailedException $exception) {
            self::assertSame('[MAIL_3950] The server refused the credentials (535 5.7.8).', $exception->getMessage());
            self::assertSame(['5.7.8 Username and Password not accepted'], $exception->reply->lines);
        }

        self::assertStringEndsWith('|', $connection->commands(), 'the empty response');
        self::assertSame(0, $connection->remaining());
    }

    #[Test]
    public function aChallengeAfterPlainIsAnsweredWithAnEmptyLineToo(): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', ...self::EHLO_AFTER_TLS, '334 ', '235 OK']);

        new SmtpSession($connection, self::submission())->open();

        self::assertStringEndsWith('|AUTH PLAIN ' . base64_encode("\0ana\0secret") . '|', $connection->commands());
    }

    #[Test]
    public function credentialsRefusedForNowAreDeferred(): void
    {
        $this->expectExceptionObject(DeliveryDeferredException::byReply('AUTH', new SmtpReply(454, ['4.7.0 Try later'])));

        new SmtpSession(self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', ...self::EHLO_AFTER_TLS, '454 4.7.0 Try later']), self::submission())->open();
    }

    /** @return iterable<string, array{list<string>}> */
    public static function noCommonMechanism(): iterable
    {
        yield 'only a token mechanism' => [['250-mx', '250 AUTH XOAUTH2']];
        yield 'no AUTH at all' => [['250 mx']];
        yield 'an unknown mechanism' => [['250-mx', '250 AUTH CRAM-MD5']];
    }

    /** @param list<string> $ehlo */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('noCommonMechanism')]
    public function aPasswordIsNotSentWithoutAMechanismItWorksWith(array $ehlo): void
    {
        $connection = self::script([self::GREETING, ...self::EHLO_BEFORE_TLS, '220 Ready', ...$ehlo]);

        try {
            new SmtpSession($connection, self::submission())->open();
            self::fail('opened');
        } catch (MailConfigurationException $exception) {
            self::assertSame(MailCode::NoCommonMechanism, $exception->errorCode);
        }

        self::assertStringNotContainsString('AUTH', $connection->commands());
    }

    // The message delivered: MAIL, RCPT, DATA and the data.

    #[Test]
    public function aMessageGoesToEveryRecipient(): void
    {
        $raw = "Subject: x\r\n\r\nbody\r\n";
        $connection = self::script(['250 2.1.0 OK', '250 2.1.5 OK', '251 2.1.5 Forwarded', '354 Go ahead', '250 2.0.0 Queued as 4F2A']);

        $reply = self::session($connection)->deliver(new Address('bounces@example.org'), [new Address('ana@example.net'), new Address('bia@example.net')], $raw, self::capabilities('SIZE 1000'));

        self::assertSame(
            'MAIL FROM:<bounces@example.org> SIZE=' . strlen($raw) . '|RCPT TO:<ana@example.net>|RCPT TO:<bia@example.net>|DATA|' . rtrim($raw . ".\r\n", "\r\n"),
            $connection->commands(),
        );
        self::assertSame($raw . ".\r\n", $connection->written[4]);
        self::assertSame(250, $reply->code);
        self::assertSame('2.0.0 Queued as 4F2A', $reply->text());
    }

    #[Test]
    public function withoutASizeLimitMailFromCarriesNoSize(): void
    {
        $connection = self::script(['250 OK', '250 OK', '354 Go', '250 OK']);

        self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities('SIZE'));

        self::assertSame("MAIL FROM:<a@example.org>\r\n", $connection->written[0]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMessageOverTheServersLimitIsNotSent(): void
    {
        $connection = self::script([]);

        try {
            self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], str_repeat('x', 101), self::capabilities('SIZE 100'));
            self::fail('sent');
        } catch (InvalidMessageException $exception) {
            self::assertSame('[MAIL_3913] The message takes 101 bytes, more than the 100 the server accepts.', $exception->getMessage());
        }

        self::assertSame([], $connection->written);
    }

    #[Test]
    public function aMessageAtTheServersLimitIsSent(): void
    {
        $connection = self::script(['250 OK', '250 OK', '354 Go', '250 OK']);

        self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], str_repeat('x', 98) . "\r\n", self::capabilities('SIZE 100'));

        self::assertSame("MAIL FROM:<a@example.org> SIZE=100\r\n", $connection->written[0]);
    }

    #[Test]
    public function aRefusedRecipientEndsTheTransactionWithRset(): void
    {
        $connection = self::script(['250 OK', '250 OK', '550 5.1.1 No such user', '250 Flushed']);

        try {
            self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org'), new Address('c@example.org'), new Address('d@example.org')], "x\r\n", self::capabilities());
            self::fail('delivered');
        } catch (DeliveryRejectedException $exception) {
            self::assertSame('[MAIL_3965] The server rejected recipient 2 of 3 with 550 5.1.1.', $exception->getMessage());
            self::assertSame('RCPT', $exception->command);
            self::assertSame(550, $exception->reply->code);
        }

        self::assertSame('MAIL FROM:<a@example.org>|RCPT TO:<b@example.org>|RCPT TO:<c@example.org>|RSET', $connection->commands());
    }

    #[Test]
    public function aRecipientRefusedForNowIsDeferred(): void
    {
        $connection = self::script(['250 OK', '450 4.2.1 Mailbox busy', '250 Flushed']);

        try {
            self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
            self::fail('delivered');
        } catch (DeliveryDeferredException $exception) {
            self::assertSame('[MAIL_3960] The server deferred RCPT with 450 4.2.1: try again later.', $exception->getMessage());
            self::assertSame('RCPT', $exception->command);
        }

        self::assertStringEndsWith('|RSET', $connection->commands());
    }

    /** @return iterable<string, array{int}> */
    public static function codesOutOfPlaceForARecipient(): iterable
    {
        yield 'another 2xx' => [252];
        yield '354' => [354];
        yield '399' => [399];
    }

    #[Test]
    #[DataProvider('codesOutOfPlaceForARecipient')]
    public function aRecipientAnsweredWithACodeOutOfPlaceIsAProtocolFailure(int $code): void
    {
        $connection = self::script(['250 OK', $code . ' What?', '250 Flushed']);

        try {
            self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
            self::fail('delivered');
        } catch (UnexpectedReplyException $exception) {
            self::assertSame(['RCPT', $code], [$exception->command, $exception->replyCode]);
        }

        self::assertStringEndsWith('|RCPT TO:<b@example.org>|RSET', $connection->commands());
    }

    /** @return iterable<string, array{string|Throwable}> */
    public static function failedResets(): iterable
    {
        yield 'a lost connection' => [ConnectionLostException::closedByServer()];
        yield 'a timeout' => [SmtpTimeoutException::after(1.0)];
        yield 'a broken reply' => ['garbage'];
    }

    #[Test]
    #[DataProvider('failedResets')]
    public function aFailedRsetDoesNotHideTheRefusal(string|Throwable $outcome): void
    {
        $connection = self::script(['250 OK', '550 5.1.1 No such user', $outcome]);

        $this->expectException(DeliveryRejectedException::class);

        self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
    }

    /** @return iterable<string, array{list<string>, Exception}> */
    public static function refusalsWhileDelivering(): iterable
    {
        yield 'MAIL for good' => [['550 5.7.1 Sender denied'], DeliveryRejectedException::byReply('MAIL', new SmtpReply(550, ['5.7.1 Sender denied']))];
        yield 'MAIL for now' => [['451 4.3.0 Try later'], DeliveryDeferredException::byReply('MAIL', new SmtpReply(451, ['4.3.0 Try later']))];
        yield 'MAIL with a code out of place' => [['354 What?'], UnexpectedReplyException::toCommand('MAIL', 354)];
        yield 'MAIL with 500' => [['500 Syntax error'], DeliveryRejectedException::byReply('MAIL', new SmtpReply(500, ['Syntax error']))];
        yield 'MAIL with 400' => [['400 Try later'], DeliveryDeferredException::byReply('MAIL', new SmtpReply(400, ['Try later']))];
        yield 'MAIL with 399' => [['399 What?'], UnexpectedReplyException::toCommand('MAIL', 399)];
        yield 'RCPT with 500' => [['250 OK', '500 Syntax error', '250 Flushed'], DeliveryRejectedException::recipient(1, 1, new SmtpReply(500, ['Syntax error']))];
        yield 'DATA for good' => [['250 OK', '250 OK', '554 5.5.1 No valid recipients'], DeliveryRejectedException::byReply('DATA', new SmtpReply(554, ['5.5.1 No valid recipients']))];
        yield 'the data for good' => [['250 OK', '250 OK', '354 Go', '552 5.3.4 Too big'], DeliveryRejectedException::byReply('DATA', new SmtpReply(552, ['5.3.4 Too big']))];
        yield 'the data for now' => [['250 OK', '250 OK', '354 Go', '451 4.7.1 Greylisted'], DeliveryDeferredException::byReply('DATA', new SmtpReply(451, ['4.7.1 Greylisted']))];
        yield 'DATA with a code out of place' => [['250 OK', '250 OK', '250 What?'], UnexpectedReplyException::toCommand('DATA', 250)];
    }

    /** @param list<string> $replies */
    #[Test]
    #[DataProvider('refusalsWhileDelivering')]
    public function aRefusalWhileDeliveringNamesTheCommand(array $replies, Exception $expected): void
    {
        $this->expectExceptionObject($expected);

        self::session(self::script($replies))->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
    }

    /** @return iterable<string, array{Throwable}> */
    public static function lostAfterTheData(): iterable
    {
        yield 'the connection' => [ConnectionLostException::closedByServer()];
        yield 'the time' => [SmtpTimeoutException::after(30.0)];
        yield 'the reply' => [MalformedReplyException::line()];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('lostAfterTheData')]
    public function noReplyAfterTheDataLeavesTheDeliveryUncertain(Throwable $failure): void
    {
        try {
            self::session(self::script(['250 OK', '250 OK', '354 Go', $failure]))->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
            self::fail('delivered');
        } catch (DeliveryUncertainException $exception) {
            self::assertSame(MailCode::Uncertain, $exception->errorCode);
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    #[TestWith([300])]
    #[TestWith([354])]
    #[TestWith([399])]
    public function aReplyToTheDataThatNeitherAcceptsNorRefusesLeavesTheDeliveryUncertain(int $code): void
    {
        try {
            self::session(self::script(['250 OK', '250 OK', '354 Go', $code . ' What?']))->deliver(new Address('a@example.org'), [new Address('b@example.org')], "x\r\n", self::capabilities());
            self::fail('delivered');
        } catch (DeliveryUncertainException $exception) {
            self::assertEquals(UnexpectedReplyException::toCommand('DATA', $code), $exception->getPrevious());
        }
    }

    #[Test]
    public function aWriteThatFailsDuringTheDataIsAPlainConnectionFailure(): void
    {
        $connection = self::script(['250 OK', '250 OK', '354 Go'], writeFailure: ConnectionLostException::closedByServer());

        $this->expectExceptionObject(ConnectionLostException::closedByServer());

        self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], "Subject: x\r\n\r\nbody\r\n", self::capabilities());
    }

    #[Test]
    public function linesThatStartWithADotAreDoubled(): void
    {
        $connection = self::script(['250 OK', '250 OK', '354 Go', '250 OK']);

        self::session($connection)->deliver(new Address('a@example.org'), [new Address('b@example.org')], ".first\r\nmiddle.\r\n..two\r\n.\r\nlast", self::capabilities());

        self::assertSame("..first\r\nmiddle.\r\n...two\r\n..\r\nlast\r\n.\r\n", $connection->written[3]);
    }

    #[Test]
    public function quitIsSentAndItsFailuresAreIgnored(): void
    {
        $connection = self::script(['221 2.0.0 Bye']);
        self::session($connection)->quit();
        self::assertSame('QUIT', $connection->commands());

        foreach ([ConnectionLostException::closedByServer(), SmtpTimeoutException::after(1.0), 'garbage'] as $outcome) {
            $connection = self::script([$outcome]);
            self::session($connection)->quit();
            self::assertSame(0, $connection->remaining());
        }
    }

    // Replies read: RFC 5321 §4.2.

    #[Test]
    public function aMultilineReplyKeepsEveryLine(): void
    {
        $connection = self::script([self::GREETING, '250-mx.example.org', '250-', '250-SIZE 10', '250 AUTH PLAIN']);
        $capabilities = new SmtpSession($connection, SmtpSettings::unencrypted())->open();

        self::assertSame(10, $capabilities->sizeLimit());
        self::assertSame(['PLAIN'], $capabilities->authMechanisms());
    }

    #[Test]
    public function aReplyMayBeTheCodeAlone(): void
    {
        $connection = self::script(['250']);
        self::session($connection)->quit();

        $connection = self::script(['220', '250']);
        self::assertSame([], new SmtpSession($connection, SmtpSettings::unencrypted())->open()->authMechanisms());
    }

    /** @return iterable<string, array{string}> */
    public static function malformedReplies(): iterable
    {
        yield 'a letter in the code' => ['25O OK'];
        yield 'a code over 599' => ['600 OK'];
        yield 'a code under 200' => ['199 OK'];
        yield 'two digits' => ['25 OK'];
        yield 'no separator' => ['250OK'];
        yield 'an empty line' => [''];
        yield 'text alone' => ['OK'];
        yield 'a line feed inside' => ["220 mx\nESMTP"];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('malformedReplies')]
    public function aReplyLineMustStartWithAThreeDigitCode(string $line): void
    {
        $this->expectExceptionObject(MalformedReplyException::line());

        new SmtpSession(self::script([$line]), SmtpSettings::unencrypted())->open();
    }

    #[Test]
    #[Group('fail-closed')]
    public function theLinesOfOneReplyShareTheirCode(): void
    {
        $this->expectExceptionObject(InconsistentReplyException::codes());

        new SmtpSession(self::script(['220-mx', '250 ESMTP']), SmtpSettings::unencrypted())->open();
    }

    #[Test]
    public function aReplyOf100LinesIsRead(): void
    {
        $connection = self::script([self::GREETING, ...array_fill(0, 99, '250-x'), '250 SIZE 10']);

        self::assertSame(10, new SmtpSession($connection, SmtpSettings::unencrypted())->open()->sizeLimit());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aReplyOfMoreThan100LinesIsRefused(): void
    {
        $connection = self::script([self::GREETING, ...array_fill(0, 100, '250-x'), '250 last']);

        $this->expectExceptionObject(ReplyTooLongException::tooManyLines(100));

        new SmtpSession($connection, SmtpSettings::unencrypted())->open();
    }

    /**
     * @param list<string|Throwable> $replies
     */
    private static function script(array $replies, ?Throwable $tlsFailure = null, ?Throwable $writeFailure = null): ScriptedConnection
    {
        return new ScriptedConnection($replies, $tlsFailure, $writeFailure);
    }

    private static function session(ScriptedConnection $connection): SmtpSession
    {
        return new SmtpSession($connection, SmtpSettings::unencrypted());
    }

    private static function submission(): SmtpSettings
    {
        return new SmtpSettings('smtp.example.org', 587, Encryption::StartTls, SmtpCredentials::password('ana', 'secret'), localDomain: 'client.example.org');
    }

    private static function capabilities(string ...$keywords): Capabilities
    {
        return Capabilities::fromEhlo(new SmtpReply(250, ['mx', ...array_values($keywords)]));
    }
}
