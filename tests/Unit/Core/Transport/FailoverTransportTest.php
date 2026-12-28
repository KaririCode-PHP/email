<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Core\Transport;

use KaririCode\Email\Address;
use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Core\Transport\FailoverTransport;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\AllTransportsFailedException;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectFailedException;
use KaririCode\Email\Exception\ConnectionLostException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\MalformedReplyException;
use KaririCode\Email\Exception\NoBodyException;
use KaririCode\Email\Exception\NoCommonMechanismException;
use KaririCode\Email\Exception\NoTransportsException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\SentMessage;
use KaririCode\Email\Tests\Support\ScriptedTransport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

#[CoversClass(FailoverTransport::class)]
#[UsesClass(Address::class)]
#[UsesClass(Email::class)]
#[UsesClass(SentMessage::class)]
#[UsesClass(SmtpReply::class)]
final class FailoverTransportTest extends TestCase
{
    #[Test]
    public function theFirstTransportThatSendsWins(): void
    {
        $sent = self::sent();
        $first = new ScriptedTransport($sent);
        $second = new ScriptedTransport(self::sent());

        self::assertSame($sent, new FailoverTransport($first, $second)->send(self::email()));
        self::assertSame([1, 0], [$first->sends, $second->sends]);
    }

    /** @return iterable<string, array{Throwable}> */
    public static function failuresWorthAnotherServer(): iterable
    {
        yield 'no connection' => [ConnectFailedException::withError(111)];
        yield 'a deferral' => [DeliveryDeferredException::byReply('MAIL', new SmtpReply(451, ['4.3.0 Busy']))];
        yield 'a timeout' => [SmtpTimeoutException::after(30.0)];
        yield 'a broken reply' => [MalformedReplyException::line()];
        yield 'refused credentials' => [AuthenticationFailedException::rejected(new SmtpReply(535, ['5.7.8 No']))];
    }

    #[Test]
    #[DataProvider('failuresWorthAnotherServer')]
    public function aServerFailureMovesToTheNextTransport(Throwable $failure): void
    {
        $sent = self::sent();
        $first = new ScriptedTransport($failure);
        $second = new ScriptedTransport($sent);

        self::assertSame($sent, new FailoverTransport($first, $second)->send(self::email()));
        self::assertSame([1, 1], [$first->sends, $second->sends]);
    }

    /** @return iterable<string, array{Throwable}> */
    public static function failuresAnotherServerCannotFix(): iterable
    {
        yield 'a rejected recipient' => [DeliveryRejectedException::recipient(1, 1, new SmtpReply(550, ['5.1.1 Unknown']))];
        yield 'an invalid message' => [NoBodyException::inMessage()];
        yield 'a delivery that may have happened' => [DeliveryUncertainException::afterData(ConnectionLostException::closedByServer())];
        yield 'a configuration error' => [NoCommonMechanismException::withServer()];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('failuresAnotherServerCannotFix')]
    public function aFailureOfTheMessageItselfStopsAtOnce(Throwable $failure): void
    {
        $second = new ScriptedTransport(self::sent());

        try {
            new FailoverTransport(new ScriptedTransport($failure), $second)->send(self::email());
            self::fail('sent');
        } catch (Throwable $caught) {
            self::assertSame($failure, $caught);
        }

        self::assertSame(0, $second->sends);
    }

    #[Test]
    public function whenEveryTransportFailsTheLastFailureIsChained(): void
    {
        $last = SmtpTimeoutException::after(5.0);
        $transports = [new ScriptedTransport(ConnectFailedException::withError(111)), new ScriptedTransport(ConnectionLostException::closedByServer()), new ScriptedTransport($last)];

        try {
            new FailoverTransport(...$transports)->send(self::email());
            self::fail('sent');
        } catch (AllTransportsFailedException $exception) {
            self::assertSame(3, $exception->attempts);
            self::assertSame($last, $exception->getPrevious());
            self::assertSame('[MAIL_3975] All 3 transports failed; the last failure is chained.', $exception->getMessage());
        }

        self::assertSame([1, 1, 1], array_map(static fn(ScriptedTransport $transport): int => $transport->sends, $transports));
    }

    #[Test]
    public function aFailoverNeedsATransport(): void
    {
        $this->expectExceptionObject(NoTransportsException::inFailover());

        new FailoverTransport();
    }

    #[Test]
    public function theTransportsKeepTheirOrder(): void
    {
        $first = new ScriptedTransport(self::sent());
        $second = new ScriptedTransport(self::sent());

        self::assertSame([$first, $second], new FailoverTransport($first, $second)->transports);
        self::assertSame([$first, $second], new FailoverTransport(...['a' => $first, 'b' => $second])->transports);
    }

    private static function email(): Email
    {
        return new Email(new Address('a@example.org'))->withTo(new Address('b@example.org'))->withText('x');
    }

    private static function sent(): SentMessage
    {
        return new SentMessage('<1@example.org>', new Address('a@example.org'), [new Address('b@example.org')], 100);
    }
}
