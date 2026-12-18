<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Exception\AllTransportsFailedException;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\ConnectionLostException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\DuplicateContentIdException;
use KaririCode\Email\Exception\GreetingRefusedException;
use KaririCode\Email\Exception\InconsistentReplyException;
use KaririCode\Email\Exception\InvalidAddressException;
use KaririCode\Email\Exception\InvalidBodyException;
use KaririCode\Email\Exception\InvalidCaFileException;
use KaririCode\Email\Exception\InvalidContentIdException;
use KaririCode\Email\Exception\InvalidContentTypeException;
use KaririCode\Email\Exception\InvalidCredentialsException;
use KaririCode\Email\Exception\InvalidDisplayNameException;
use KaririCode\Email\Exception\InvalidFilenameException;
use KaririCode\Email\Exception\InvalidHeaderNameException;
use KaririCode\Email\Exception\InvalidHeaderValueException;
use KaririCode\Email\Exception\InvalidHostException;
use KaririCode\Email\Exception\InvalidLimitException;
use KaririCode\Email\Exception\InvalidLocalDomainException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\InvalidPortException;
use KaririCode\Email\Exception\InvalidSubjectException;
use KaririCode\Email\Exception\InvalidTimeoutException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\Exception\MalformedReplyException;
use KaririCode\Email\Exception\MessageTooLargeException;
use KaririCode\Email\Exception\NoBodyException;
use KaririCode\Email\Exception\NoCommonMechanismException;
use KaririCode\Email\Exception\NoRecipientsException;
use KaririCode\Email\Exception\NoTransportsException;
use KaririCode\Email\Exception\PlaintextAuthenticationException;
use KaririCode\Email\Exception\ReplyTooLongException;
use KaririCode\Email\Exception\ReservedHeaderException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Email\Exception\StartTlsUnavailableException;
use KaririCode\Email\Exception\TlsFailedException;
use KaririCode\Email\Exception\UnexpectedReplyException;
use KaririCode\Exception\Category;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AllTransportsFailedException::class)]
#[CoversClass(AuthenticationFailedException::class)]
#[CoversClass(ConnectFailedException::class)]
#[CoversClass(ConnectionLostException::class)]
#[CoversClass(DeliveryDeferredException::class)]
#[CoversClass(DeliveryRejectedException::class)]
#[CoversClass(DeliveryUncertainException::class)]
#[CoversClass(DuplicateContentIdException::class)]
#[CoversClass(GreetingRefusedException::class)]
#[CoversClass(InconsistentReplyException::class)]
#[CoversClass(InvalidAddressException::class)]
#[CoversClass(InvalidBodyException::class)]
#[CoversClass(InvalidCaFileException::class)]
#[CoversClass(InvalidContentIdException::class)]
#[CoversClass(InvalidContentTypeException::class)]
#[CoversClass(InvalidCredentialsException::class)]
#[CoversClass(InvalidDisplayNameException::class)]
#[CoversClass(InvalidFilenameException::class)]
#[CoversClass(InvalidHeaderNameException::class)]
#[CoversClass(InvalidHeaderValueException::class)]
#[CoversClass(InvalidHostException::class)]
#[CoversClass(InvalidLimitException::class)]
#[CoversClass(InvalidLocalDomainException::class)]
#[CoversClass(InvalidPortException::class)]
#[CoversClass(InvalidSubjectException::class)]
#[CoversClass(InvalidTimeoutException::class)]
#[CoversClass(MalformedReplyException::class)]
#[CoversClass(MessageTooLargeException::class)]
#[CoversClass(NoBodyException::class)]
#[CoversClass(NoCommonMechanismException::class)]
#[CoversClass(NoRecipientsException::class)]
#[CoversClass(NoTransportsException::class)]
#[CoversClass(PlaintextAuthenticationException::class)]
#[CoversClass(ReplyTooLongException::class)]
#[CoversClass(ReservedHeaderException::class)]
#[CoversClass(SmtpTimeoutException::class)]
#[CoversClass(StartTlsUnavailableException::class)]
#[CoversClass(TlsFailedException::class)]
#[CoversClass(UnexpectedReplyException::class)]
#[CoversClass(MailCode::class)]
#[UsesClass(SmtpReply::class)]
final class MailExceptionsTest extends TestCase
{
    /** @return iterable<string, array{MailException, MailCode, string, Category}> */
    public static function failures(): iterable
    {
        $v = Category::Validation;
        $c = Category::Configuration;
        $r = Category::Runtime;

        yield 'address' => [InvalidAddressException::malformed(), MailCode::InvalidAddress, 'An address must read local-part@domain: an ASCII local part of dot-separated atoms, at most 64 octets, and a domain of DNS labels of at most 63 octets, 254 octets in all.', $v];
        yield 'display name' => [InvalidDisplayNameException::malformed(), MailCode::InvalidDisplayName, 'A display name must be valid UTF-8 without control characters, at most 256 bytes.', $v];
        yield 'header name' => [InvalidHeaderNameException::malformed(), MailCode::InvalidHeaderName, 'A header name must be 1 to 76 printable ASCII characters other than a colon.', $v];
        yield 'header value' => [InvalidHeaderValueException::forHeader('X-Note'), MailCode::InvalidHeaderValue, 'Header "X-Note" must be valid UTF-8 on one line, without control characters, at most 900 bytes.', $v];
        yield 'reserved header' => [ReservedHeaderException::named('Bcc'), MailCode::ReservedHeader, 'Header "Bcc" is written from the message itself; set it through Email, not as a header.', $v];
        yield 'subject' => [InvalidSubjectException::malformed(), MailCode::InvalidSubject, 'The subject must be valid UTF-8 on one line, without control characters.', $v];
        yield 'text body' => [InvalidBodyException::textNotUtf8(), MailCode::InvalidBody, 'The text body must be valid UTF-8.', $v];
        yield 'HTML body' => [InvalidBodyException::htmlNotUtf8(), MailCode::InvalidBody, 'The HTML body must be valid UTF-8.', $v];
        yield 'filename' => [InvalidFilenameException::malformed(), MailCode::InvalidFilename, 'An attachment filename must be 1 to 255 bytes of UTF-8, without control characters, slashes or backslashes, and not "." or "..".', $v];
        yield 'content type' => [InvalidContentTypeException::malformed(), MailCode::InvalidContentType, 'A content type must read type/subtype, such as application/pdf, without parameters.', $v];
        yield 'content id' => [InvalidContentIdException::malformed(), MailCode::InvalidContentId, 'A content id must read id-left@id-right, such as logo@example.com (RFC 2392).', $v];
        yield 'duplicate content id' => [DuplicateContentIdException::shared('logo@example.org'), MailCode::DuplicateContentId, 'Two inline attachments share the content id "logo@example.org".', $v];
        yield 'no recipients' => [NoRecipientsException::inMessage(), MailCode::NoRecipients, 'The message needs at least one To, Cc or Bcc recipient.', $v];
        yield 'no body' => [NoBodyException::inMessage(), MailCode::NoBody, 'The message needs a text or an HTML body.', $v];
        yield 'too large for the server' => [MessageTooLargeException::beyondServerLimit(2048, 1024), MailCode::MessageTooLarge, 'The message takes 2048 bytes, more than the 1024 the server accepts.', $v];
        yield 'too large for the writer' => [MessageTooLargeException::beyondWriterLimit(4096, 2048), MailCode::MessageTooLarge, 'The message takes 4096 bytes, more than the 2048 the writer accepts.', $v];
        yield 'host' => [InvalidHostException::malformed(), MailCode::InvalidHost, 'The SMTP host must be a host name or an IP address.', $c];
        yield 'port' => [InvalidPortException::outOfRange(), MailCode::InvalidPort, 'The SMTP port must be from 1 to 65535.', $c];
        yield 'timeout' => [InvalidTimeoutException::outOfRange(), MailCode::InvalidTimeout, 'The timeout must be more than 0 and at most 600 seconds.', $c];
        yield 'local domain' => [InvalidLocalDomainException::malformed(), MailCode::InvalidLocalDomain, 'The local domain sent with EHLO must be a host name or an address literal such as [192.0.2.1].', $c];
        yield 'plaintext authentication' => [PlaintextAuthenticationException::withoutTls(), MailCode::PlaintextAuthentication, 'Credentials go only over TLS: use Encryption::StartTls or Encryption::Implicit, or a loopback host.', $c];
        yield 'no transports' => [NoTransportsException::inFailover(), MailCode::NoTransports, 'A failover needs at least one transport.', $c];
        yield 'no common mechanism' => [NoCommonMechanismException::withServer(), MailCode::NoCommonMechanism, 'The server offers no authentication mechanism these credentials support.', $c];
        yield 'limit' => [InvalidLimitException::belowMinimum(1024), MailCode::InvalidLimit, 'The message size limit must be at least 1024 bytes.', $c];
        yield 'credentials' => [InvalidCredentialsException::malformed(), MailCode::InvalidCredentials, 'A username and a secret must be non-empty and free of control characters.', $c];
        yield 'CA file' => [InvalidCaFileException::malformed(), MailCode::InvalidCaFile, 'The CA file must be a non-empty path without control characters.', $c];
        yield 'malformed reply' => [MalformedReplyException::line(), MailCode::MalformedReply, 'The server sent a reply line that is not a code from 200 to 599 followed by a space, a hyphen or the end of the line (RFC 5321 §4.2).', Category::Protocol];
        yield 'too many lines' => [ReplyTooLongException::tooManyLines(100), MailCode::ReplyTooLong, 'The server sent a reply of more than 100 lines.', Category::Protocol];
        yield 'line too long' => [ReplyTooLongException::lineTooLong(2048), MailCode::ReplyTooLong, 'The server sent a reply line longer than 2048 bytes.', Category::Protocol];
        yield 'inconsistent reply' => [InconsistentReplyException::codes(), MailCode::InconsistentReply, 'The lines of a multiline reply carry different codes (RFC 5321 §4.2.1).', Category::Protocol];
        yield 'unexpected reply' => [UnexpectedReplyException::toCommand('MAIL', 354), MailCode::UnexpectedReply, 'The server answered MAIL with 354, which RFC 5321 does not allow there.', Category::Protocol];
        yield 'connect' => [ConnectFailedException::withError(111), MailCode::ConnectFailed, 'Cannot connect to the SMTP server (error 111).', $r];
        yield 'TLS' => [TlsFailedException::handshake(), MailCode::TlsFailed, 'The TLS handshake with the SMTP server failed: the certificate must be valid for the host and signed by a trusted authority or the CA file.', $r];
        yield 'STARTTLS' => [StartTlsUnavailableException::notOffered(), MailCode::StartTlsUnavailable, 'The server does not offer STARTTLS, and the settings require it.', $r];
        yield 'greeting' => [GreetingRefusedException::withReply(new SmtpReply(554, ['5.7.1 No service'])), MailCode::GreetingRefused, 'The server refused the session with 554 5.7.1.', $r];
        yield 'connection lost' => [ConnectionLostException::closedByServer(), MailCode::ConnectionLost, 'The server closed the connection.', $r];
        yield 'credentials refused' => [AuthenticationFailedException::rejected(new SmtpReply(535, ['5.7.8 Bad credentials'])), MailCode::AuthenticationRejected, 'The server refused the credentials (535 5.7.8).', Category::Unauthenticated];
        yield 'timeout of 30' => [SmtpTimeoutException::after(30.0), MailCode::TimedOut, 'The SMTP server did not answer within 30 seconds.', Category::DeadlineExceeded];
        yield 'timeout of 2.5' => [SmtpTimeoutException::after(2.5), MailCode::TimedOut, 'The SMTP server did not answer within 2.5 seconds.', Category::DeadlineExceeded];
        yield 'timeout of 0.001' => [SmtpTimeoutException::after(0.001), MailCode::TimedOut, 'The SMTP server did not answer within 0.001 seconds.', Category::DeadlineExceeded];
        yield 'deferred' => [DeliveryDeferredException::byReply('RCPT', new SmtpReply(450, ['4.2.1 Busy'])), MailCode::Deferred, 'The server deferred RCPT with 450 4.2.1: try again later.', $r];
        yield 'rejected' => [DeliveryRejectedException::byReply('DATA', new SmtpReply(552, ['Too big'])), MailCode::Rejected, 'The server rejected DATA with 552.', $v];
        yield 'recipient rejected' => [DeliveryRejectedException::recipient(2, 3, new SmtpReply(550, ['5.1.1 Unknown'])), MailCode::Rejected, 'The server rejected recipient 2 of 3 with 550 5.1.1.', $v];
        yield 'uncertain' => [DeliveryUncertainException::afterData(ConnectionLostException::closedByServer()), MailCode::Uncertain, 'The server did not confirm the message after its data was sent; it may have been delivered, so do not send it again without checking.', $r];
        yield 'all transports' => [AllTransportsFailedException::after(2, null), MailCode::AllTransportsFailed, 'All 2 transports failed; the last failure is chained.', $r];
    }

    #[Test]
    #[DataProvider('failures')]
    public function eachFailureCarriesItsCodeItsCategoryAndAPrefixedMessage(MailException $exception, MailCode $code, string $message, Category $category): void
    {
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[MAIL_{$code->value}] {$message}", $exception->getMessage());
        self::assertSame($category, Category::of($exception));
    }

    #[Test]
    public function aReplyFromTheServerTravelsWithTheFailure(): void
    {
        $reply = new SmtpReply(550, ['5.1.1 Unknown']);

        self::assertSame($reply, DeliveryRejectedException::recipient(1, 1, $reply)->reply);
        self::assertSame('RCPT', DeliveryRejectedException::recipient(1, 1, $reply)->command);
        self::assertSame('DATA', DeliveryRejectedException::byReply('DATA', $reply)->command);
        self::assertSame($reply, DeliveryDeferredException::byReply('MAIL', $reply)->reply);
        self::assertSame('MAIL', DeliveryDeferredException::byReply('MAIL', $reply)->command);
        self::assertSame($reply, AuthenticationFailedException::rejected($reply)->reply);
        self::assertSame($reply, GreetingRefusedException::withReply($reply)->reply);
    }

    #[Test]
    public function whatVariesIsTypedData(): void
    {
        self::assertSame('X-Note', InvalidHeaderValueException::forHeader('X-Note')->header);
        self::assertSame('Bcc', ReservedHeaderException::named('Bcc')->header);
        self::assertSame('logo@example.org', DuplicateContentIdException::shared('logo@example.org')->contentId);
        self::assertSame([2048, 1024], [MessageTooLargeException::beyondServerLimit(2048, 1024)->bytes, MessageTooLargeException::beyondServerLimit(2048, 1024)->limit]);
        self::assertSame([4096, 2048], [MessageTooLargeException::beyondWriterLimit(4096, 2048)->bytes, MessageTooLargeException::beyondWriterLimit(4096, 2048)->limit]);
        self::assertSame(1024, InvalidLimitException::belowMinimum(1024)->minimum);
        self::assertSame(100, ReplyTooLongException::tooManyLines(100)->limit);
        self::assertSame(2048, ReplyTooLongException::lineTooLong(2048)->limit);
        self::assertSame(['MAIL', 354], [UnexpectedReplyException::toCommand('MAIL', 354)->command, UnexpectedReplyException::toCommand('MAIL', 354)->replyCode]);
        self::assertSame(111, ConnectFailedException::withError(111)->error);
    }

    #[Test]
    public function aCatchOfTheNamesOf2xKeepsWorking(): void
    {
        self::assertInstanceOf(InvalidMessageException::class, InvalidBodyException::textNotUtf8());
        self::assertInstanceOf(InvalidMessageException::class, MessageTooLargeException::beyondWriterLimit(2, 1));
        self::assertInstanceOf(MailConfigurationException::class, InvalidPortException::outOfRange());
        self::assertInstanceOf(SmtpProtocolException::class, UnexpectedReplyException::toCommand('DATA', 250));
        self::assertInstanceOf(ConnectionFailedException::class, GreetingRefusedException::withReply(new SmtpReply(554, ['no'])));
        self::assertInstanceOf(MailException::class, ConnectionLostException::closedByServer());
    }

    #[Test]
    public function theCauseIsChainedWhereThereIsOne(): void
    {
        $lost = ConnectionLostException::closedByServer();

        self::assertSame($lost, DeliveryUncertainException::afterData($lost)->getPrevious());
        self::assertSame($lost, AllTransportsFailedException::after(3, $lost)->getPrevious());
        self::assertSame(3, AllTransportsFailedException::after(3, $lost)->attempts);
        self::assertNull(AllTransportsFailedException::after(1, null)->getPrevious());
        self::assertNull(NoBodyException::inMessage()->getPrevious());
    }

    #[Test]
    public function theCodesSitInTheBlockOfThePackage(): void
    {
        self::assertSame('MAIL', MailCode::prefix());
        self::assertSame([3900, 3999], [MailCode::block()->first, MailCode::block()->last]);

        foreach (MailCode::cases() as $case) {
            self::assertTrue(MailCode::block()->contains($case->value), $case->name);
        }
    }
}
