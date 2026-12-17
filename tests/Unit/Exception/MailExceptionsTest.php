<?php

declare(strict_types=1);

namespace KaririCode\Email\Tests\Unit\Exception;

use KaririCode\Email\Core\Smtp\SmtpReply;
use KaririCode\Email\Exception\AllTransportsFailedException;
use KaririCode\Email\Exception\AuthenticationFailedException;
use KaririCode\Email\Exception\ConnectionFailedException;
use KaririCode\Email\Exception\DeliveryDeferredException;
use KaririCode\Email\Exception\DeliveryRejectedException;
use KaririCode\Email\Exception\DeliveryUncertainException;
use KaririCode\Email\Exception\InvalidMessageException;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\MailConfigurationException;
use KaririCode\Email\Exception\MailException;
use KaririCode\Email\Exception\SmtpProtocolException;
use KaririCode\Email\Exception\SmtpTimeoutException;
use KaririCode\Exception\Category;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AllTransportsFailedException::class)]
#[CoversClass(AuthenticationFailedException::class)]
#[CoversClass(ConnectionFailedException::class)]
#[CoversClass(DeliveryDeferredException::class)]
#[CoversClass(DeliveryRejectedException::class)]
#[CoversClass(DeliveryUncertainException::class)]
#[CoversClass(InvalidMessageException::class)]
#[CoversClass(MailCode::class)]
#[CoversClass(MailConfigurationException::class)]
#[CoversClass(SmtpProtocolException::class)]
#[CoversClass(SmtpTimeoutException::class)]
#[UsesClass(SmtpReply::class)]
final class MailExceptionsTest extends TestCase
{
    /** @return iterable<string, array{MailException, MailCode, string, Category}> */
    public static function failures(): iterable
    {
        $v = Category::Validation;
        $c = Category::Configuration;
        $r = Category::Runtime;

        yield 'address' => [InvalidMessageException::invalidAddress(), MailCode::InvalidAddress, 'An address must read local-part@domain: an ASCII local part of dot-separated atoms, at most 64 octets, and a domain of DNS labels of at most 63 octets, 254 octets in all.', $v];
        yield 'display name' => [InvalidMessageException::invalidDisplayName(), MailCode::InvalidDisplayName, 'A display name must be valid UTF-8 without control characters, at most 256 bytes.', $v];
        yield 'header name' => [InvalidMessageException::invalidHeaderName(), MailCode::InvalidHeaderName, 'A header name must be 1 to 76 printable ASCII characters other than a colon.', $v];
        yield 'header value' => [InvalidMessageException::invalidHeaderValue('X-Note'), MailCode::InvalidHeaderValue, 'Header "X-Note" must be valid UTF-8 on one line, without control characters, at most 900 bytes.', $v];
        yield 'reserved header' => [InvalidMessageException::reservedHeader('Bcc'), MailCode::ReservedHeader, 'Header "Bcc" is written from the message itself; set it through Email, not as a header.', $v];
        yield 'subject' => [InvalidMessageException::invalidSubject(), MailCode::InvalidSubject, 'The subject must be valid UTF-8 on one line, without control characters.', $v];
        yield 'body' => [InvalidMessageException::invalidBody('HTML'), MailCode::InvalidBody, 'The HTML body must be valid UTF-8.', $v];
        yield 'filename' => [InvalidMessageException::invalidFilename(), MailCode::InvalidFilename, 'An attachment filename must be 1 to 255 bytes of UTF-8, without control characters, slashes or backslashes, and not "." or "..".', $v];
        yield 'content type' => [InvalidMessageException::invalidContentType(), MailCode::InvalidContentType, 'A content type must read type/subtype, such as application/pdf, without parameters.', $v];
        yield 'content id' => [InvalidMessageException::invalidContentId(), MailCode::InvalidContentId, 'A content id must read id-left@id-right, such as logo@example.com (RFC 2392).', $v];
        yield 'duplicate content id' => [InvalidMessageException::duplicateContentId('logo@example.org'), MailCode::DuplicateContentId, 'Two inline attachments share the content id "logo@example.org".', $v];
        yield 'no recipients' => [InvalidMessageException::noRecipients(), MailCode::NoRecipients, 'The message needs at least one To, Cc or Bcc recipient.', $v];
        yield 'no body' => [InvalidMessageException::noBody(), MailCode::NoBody, 'The message needs a text or an HTML body.', $v];
        yield 'too large' => [InvalidMessageException::tooLarge(2048, 1024, 'the server'), MailCode::MessageTooLarge, 'The message takes 2048 bytes, more than the 1024 the server accepts.', $v];
        yield 'host' => [MailConfigurationException::invalidHost(), MailCode::InvalidHost, 'The SMTP host must be a host name or an IP address.', $c];
        yield 'port' => [MailConfigurationException::invalidPort(), MailCode::InvalidPort, 'The SMTP port must be from 1 to 65535.', $c];
        yield 'timeout' => [MailConfigurationException::invalidTimeout(), MailCode::InvalidTimeout, 'The timeout must be more than 0 and at most 600 seconds.', $c];
        yield 'local domain' => [MailConfigurationException::invalidLocalDomain(), MailCode::InvalidLocalDomain, 'The local domain sent with EHLO must be a host name or an address literal such as [192.0.2.1].', $c];
        yield 'plaintext authentication' => [MailConfigurationException::plaintextAuthentication(), MailCode::PlaintextAuthentication, 'Credentials go only over TLS: use Encryption::StartTls or Encryption::Implicit, or a loopback host.', $c];
        yield 'no transports' => [MailConfigurationException::noTransports(), MailCode::NoTransports, 'A failover needs at least one transport.', $c];
        yield 'no common mechanism' => [MailConfigurationException::noCommonMechanism(), MailCode::NoCommonMechanism, 'The server offers no authentication mechanism these credentials support.', $c];
        yield 'limit' => [MailConfigurationException::invalidLimit(1024), MailCode::InvalidLimit, 'The message size limit must be at least 1024 bytes.', $c];
        yield 'credentials' => [MailConfigurationException::invalidCredentials(), MailCode::InvalidCredentials, 'A username and a secret must be non-empty and free of control characters.', $c];
        yield 'CA file' => [MailConfigurationException::invalidCaFile(), MailCode::InvalidCaFile, 'The CA file must be a non-empty path without control characters.', $c];
        yield 'malformed reply' => [SmtpProtocolException::malformedReply(), MailCode::MalformedReply, 'The server sent a reply line that is not a code from 200 to 599 followed by a space, a hyphen or the end of the line (RFC 5321 §4.2).', Category::Protocol];
        yield 'too many lines' => [SmtpProtocolException::tooManyLines(100), MailCode::ReplyTooLong, 'The server sent a reply of more than 100 lines.', Category::Protocol];
        yield 'line too long' => [SmtpProtocolException::lineTooLong(2048), MailCode::ReplyTooLong, 'The server sent a reply line longer than 2048 bytes.', Category::Protocol];
        yield 'inconsistent reply' => [SmtpProtocolException::inconsistentReply(), MailCode::InconsistentReply, 'The lines of a multiline reply carry different codes (RFC 5321 §4.2.1).', Category::Protocol];
        yield 'unexpected reply' => [SmtpProtocolException::unexpectedReply('MAIL', 354), MailCode::UnexpectedReply, 'The server answered MAIL with 354, which RFC 5321 does not allow there.', Category::Protocol];
        yield 'connect' => [ConnectionFailedException::connectFailed(111), MailCode::ConnectFailed, 'Cannot connect to the SMTP server (error 111).', $r];
        yield 'TLS' => [ConnectionFailedException::tlsFailed(), MailCode::TlsFailed, 'The TLS handshake with the SMTP server failed: the certificate must be valid for the host and signed by a trusted authority or the CA file.', $r];
        yield 'STARTTLS' => [ConnectionFailedException::startTlsUnavailable(), MailCode::StartTlsUnavailable, 'The server does not offer STARTTLS, and the settings require it.', $r];
        yield 'greeting' => [ConnectionFailedException::greetingRefused(new SmtpReply(554, ['5.7.1 No service'])), MailCode::GreetingRefused, 'The server refused the session with 554 5.7.1.', $r];
        yield 'connection lost' => [ConnectionFailedException::connectionLost(), MailCode::ConnectionLost, 'The server closed the connection.', $r];
        yield 'credentials refused' => [AuthenticationFailedException::rejected(new SmtpReply(535, ['5.7.8 Bad credentials'])), MailCode::AuthenticationRejected, 'The server refused the credentials (535 5.7.8).', Category::Unauthenticated];
        yield 'timeout of 30' => [SmtpTimeoutException::after(30.0), MailCode::TimedOut, 'The SMTP server did not answer within 30 seconds.', Category::DeadlineExceeded];
        yield 'timeout of 2.5' => [SmtpTimeoutException::after(2.5), MailCode::TimedOut, 'The SMTP server did not answer within 2.5 seconds.', Category::DeadlineExceeded];
        yield 'timeout of 0.001' => [SmtpTimeoutException::after(0.001), MailCode::TimedOut, 'The SMTP server did not answer within 0.001 seconds.', Category::DeadlineExceeded];
        yield 'deferred' => [DeliveryDeferredException::byReply('RCPT', new SmtpReply(450, ['4.2.1 Busy'])), MailCode::Deferred, 'The server deferred RCPT with 450 4.2.1: try again later.', $r];
        yield 'rejected' => [DeliveryRejectedException::byReply('DATA', new SmtpReply(552, ['Too big'])), MailCode::Rejected, 'The server rejected DATA with 552.', $v];
        yield 'recipient rejected' => [DeliveryRejectedException::recipient(2, 3, new SmtpReply(550, ['5.1.1 Unknown'])), MailCode::Rejected, 'The server rejected recipient 2 of 3 with 550 5.1.1.', $v];
        yield 'uncertain' => [DeliveryUncertainException::afterData(ConnectionFailedException::connectionLost()), MailCode::Uncertain, 'The server did not confirm the message after its data was sent; it may have been delivered, so do not send it again without checking.', $r];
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
        self::assertSame($reply, ConnectionFailedException::greetingRefused($reply)->reply);
        self::assertNull(ConnectionFailedException::connectionLost()->reply);
    }

    #[Test]
    public function theCauseIsChainedWhereThereIsOne(): void
    {
        $lost = ConnectionFailedException::connectionLost();

        self::assertSame($lost, DeliveryUncertainException::afterData($lost)->getPrevious());
        self::assertSame($lost, AllTransportsFailedException::after(3, $lost)->getPrevious());
        self::assertSame(3, AllTransportsFailedException::after(3, $lost)->attempts);
        self::assertNull(AllTransportsFailedException::after(1, null)->getPrevious());
        self::assertNull(InvalidMessageException::noBody()->getPrevious());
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
