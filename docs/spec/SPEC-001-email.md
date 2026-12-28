# SPEC-001 — kariricode/email 3.x

**Status:** Accepted
**Date:** 2026-12-16
**Specification:** KaririCode Specification 4.11.0, ARFA 1.3 level 1

The normative behaviour of the package. "MUST" and "MUST NOT" are used as in
RFC 2119; each rule names the test class that checks it.

## 1. Scope

The package builds email messages, writes them as RFC 5322 text with MIME,
and delivers them over SMTP. It does not render templates, queue, retry,
sign, or speak the HTTP APIs of providers (ADR-005).

## 2. Types

| Type | Tier | Role |
|---|---|---|
| `Email` | `@api` | the message: sender, subject, recipients, bodies, attachments, headers, envelope sender |
| `Address` | `@api` | a mailbox: an address and an optional display name |
| `Header` | `@api` | a header field the application adds |
| `Attachment` | `@api` | a file or an inline part, with its content |
| `SentMessage` | `@api` | what a send returns: Message-ID, envelope, size |
| `Text` | `@internal` | the text rules the model shares |
| `Core\Mime\MimeWriter` | `@api` | an `Email` to the bytes a server receives |
| `Core\Mime\MimeMessage` | `@api` | the Message-ID and the bytes the writer produced |
| `Core\Mime\HeaderEncoder` | `@internal` | encoded words, parameters, folding |
| `Core\Mime\MimePart` | `@internal` | one entity: headers and a body, or parts between boundaries |
| `Core\Mime\SystemClock` | `@internal` | the PSR-20 clock the writer uses by default |
| `Core\Smtp\SmtpTransport` | `@api` | a transport over SMTP |
| `Core\Smtp\SmtpSettings` | `@api` | host, port, encryption, credentials, timeout, local domain, CA file |
| `Core\Smtp\SmtpCredentials` | `@api` | a username with a password or an OAuth 2.0 token |
| `Core\Smtp\SmtpReply` | `@api` | a reply: its code and its lines |
| `Core\Smtp\Encryption` | `@api` | StartTls, Implicit, None |
| `Core\Smtp\AuthMechanism` | `@api` | PLAIN, LOGIN, XOAUTH2 |
| `Core\Smtp\Connector` | `@api` | opens a connection for a set of settings |
| `Core\Smtp\Connection` | `@api` | write, read a line, start TLS, close |
| `Core\Smtp\StreamConnector` | `@api` | the connector over PHP stream sockets |
| `Core\Smtp\StreamConnection` | `@internal` | the connection it opens |
| `Core\Smtp\SmtpSession` | `@internal` | the dialog of one connection |
| `Core\Smtp\Capabilities` | `@internal` | the keywords of an EHLO reply |
| `Core\Transport\Transport` | `@api` | `send(Email): SentMessage` |
| `Core\Transport\FailoverTransport` | `@api` | tries transports in order |
| `Core\Transport\InMemoryTransport` | `@api` | keeps what it sends, for tests |
| `Exception\MailCode` | `@api` | the codes 3900–3999 |
| `Exception\MailException` | `@api` | the marker every exception implements |
| 39 exceptions and the four interfaces of the blocks in `Exception\` | `@api` | §7 |

Every class is final; every class but `StreamConnection` and
`InMemoryTransport` is readonly, apart from the exceptions
(SpecConformanceTest).

## 3. The message

3.1. An address MUST match `local@domain`, where the local part is a
dot-atom of letters, digits and ``! # $ % & ' * + / = ? ^ _ ` { | } ~ -``,
at most 64 octets, and the domain one or more labels of letters, digits and
inner hyphens, 1–63 octets each; the whole MUST be at most 254 octets. A
display name MUST be UTF-8 without control characters, at most 256 bytes
(AddressTest).

3.2. `Address::sameMailbox()` and `key()` compare the local part as written
and the domain without case (AddressTest).

3.3. The subject MUST be UTF-8 without control characters; a body MUST be
UTF-8 (EmailTest).

3.4. A header name MUST be 1–76 characters from `!` to `~` other than `:`.
A header value MUST be UTF-8 without control characters, at most 900 bytes.
A name in `Header::RESERVED`, in any case, MUST be refused (HeaderTest).

3.5. A filename MUST be 1–255 bytes of UTF-8 without control characters,
`/` or `\`, and not `.` or `..`. A content type MUST read `type/subtype`
with token characters, and is kept in lower case. A Content-ID MUST read
`dot-atom@dot-atom`, at most 250 bytes. Two inline parts of one message
MUST NOT share a Content-ID (AttachmentTest, EmailTest).

3.6. `Email::recipients()` returns To, Cc and Bcc in that order, each
mailbox once by §3.2; `Email::sender()` returns the envelope sender, or
`From` when none is set (EmailTest).

## 4. The writer

4.1. A message without a recipient, or without a text and an HTML body,
MUST be refused (MimeWriterTest).

4.2. The header holds, in order: `Date` (RFC 5322 §3.3, from the clock),
`Message-ID` (`<` 32 hex digits `@` the domain of `From` `>`), `From`,
`Reply-To` when set, `To: undisclosed-recipients:;` when there is neither
To nor Cc, `To` and `Cc` when set, `Subject`, `MIME-Version: 1.0`, then the
application's headers in the order they were added. `Bcc` MUST NOT appear
(MimeWriterTest).

4.3. A header text that is printable ASCII, holds no `=?` and whose words
fit a line stays as it is; any other text becomes RFC 2047 B-encoded words
of at most 42 bytes of UTF-8, split between characters. A display name is
written as atoms, a quoted string or encoded words. A filename is a quoted
string, or an RFC 2231 parameter with `UTF-8''` and percent-encoded octets.
Lines fold at spaces to keep to 78 characters where the words allow; a
word that cannot fit a line of its own stays where it is (HeaderEncoderTest).

4.4. One body is one part; a text and an HTML body form
`multipart/alternative` (text first); inline attachments form
`multipart/related` around it; file attachments form `multipart/mixed`
around the rest. A boundary is `=_` and 24 hex digits (MimeWriterTest,
MimePartTest).

4.5. A body MUST have its line breaks turned into CRLF and be written
quoted-printable with `charset=utf-8`; a space at the end of the encoded
body MUST be written `=20`, after a soft line break when the line would
pass 76 characters. An attachment MUST be written base64 in lines of 76
characters, with `Content-Disposition` `inline` or `attachment`, its
filename as `name` and `filename` parameters, and its Content-ID
(MimeWriterTest).

4.6. The message MUST be 7-bit ASCII, end every line with CRLF, hold no
bare CR or LF, no line over 998 octets, and end with CRLF
(MimeWriterTest).

4.7. The content MUST be refused when it is over `maxBytes` before
encoding, and the message when it is over `maxBytes` after it; `maxBytes`
MUST be at least 1024 (MimeWriterTest).

## 5. The SMTP dialog

5.1. `StreamConnector` connects to `tls://host:port` for
`Encryption::Implicit` and `tcp://host:port` otherwise, with
`verify_peer`, `verify_peer_name`, `peer_name` set to the host, SNI, no
self-signed certificates, no compression, TLS 1.2 or 1.3, and `cafile`
when given. A refused connection MUST fail with MAIL_3940, a TLS failure
with MAIL_3941 (StreamConnectorTest).

5.2. The session reads the greeting, which MUST be 220 (MAIL_3943), and
says `EHLO` with the local domain. With `Encryption::StartTls` the EHLO
reply MUST list STARTTLS (MAIL_3942); the client sends `STARTTLS`, expects
220, starts TLS and says `EHLO` again, and only the second reply counts.
When the server sent anything after the 220 and before the handshake, the
connection MUST end before the handshake (MAIL_3941) (SmtpSessionTest,
StreamConnectorTest).

5.3. With credentials, the client uses the first of their mechanisms that
the server lists after `AUTH`: PLAIN then LOGIN for a password, XOAUTH2 for
a token; when none is listed it MUST NOT authenticate (MAIL_3926). PLAIN and
XOAUTH2 send the initial response with the command; LOGIN sends the
username and the password in answer to two 334 challenges. A 334 after the
last response is answered with an empty line. The exchange MUST end in 235;
4xx is deferred and anything else refused (MAIL_3950) (SmtpSessionTest).

5.4. Settings MUST refuse credentials with `Encryption::None` unless the
host is `localhost`, an address of 127.0.0.0/8 or `::1` (SmtpSettingsTest).

5.5. Delivery sends `MAIL FROM:<sender>`, with ` SIZE=n` when the server
gave a limit; a message over that limit MUST be refused before MAIL
(MAIL_3913). It sends `RCPT TO:<address>` for each recipient, accepting 250
and 251, then `DATA`, expecting 354, then the message with every line that
starts with `.` given a second `.`, and `.` on a line of its own. It then
expects a 2xx reply, and sends `QUIT`, whose failure is ignored
(SmtpSessionTest, StreamConnectorTest).

5.6. A reply line MUST match `[2-5][0-9]{2}` followed by a space, a hyphen
or the end of the line (MAIL_3930); the lines of one reply MUST carry one
code (MAIL_3932); a reply MUST have at most 100 lines and a line at most
2048 bytes (MAIL_3931) (SmtpSessionTest, StreamConnectorTest).

5.7. Every read and write waits at most `timeoutSeconds`, from more than 0
to 600; past it the send fails with MAIL_3955 (SmtpSettingsTest,
StreamConnectorTest).

## 6. Outcomes

6.1. A reply of 4xx where another code was expected MUST throw
`DeliveryDeferredException` (MAIL_3960), 5xx `DeliveryRejectedException`
(MAIL_3965), and 2xx or 3xx out of place `UnexpectedReplyException`, an
`SmtpProtocolException` (MAIL_3933),
each carrying the command, except after the data (6.3) (SmtpSessionTest).

6.2. A `RCPT` answered with anything but 250 or 251 MUST be followed by
`RSET`. For a 5xx the exception names the position of the recipient among the
recipients (SmtpSessionTest).

6.3. A failure while the reply to the data is awaited, or a reply to the data
that is not 2xx, 4xx or 5xx, MUST throw `DeliveryUncertainException`
(MAIL_3970) with the failure chained (SmtpSessionTest, SmtpTransportTest).

6.4. `FailoverTransport` MUST try the next transport after
`ConnectionFailedException`, `DeliveryDeferredException`,
`SmtpTimeoutException`, `SmtpProtocolException` and
`AuthenticationFailedException`, and MUST rethrow any other failure at once.
When every transport fails it throws `AllTransportsFailedException`
(MAIL_3975) with their number and the last failure chained
(FailoverTransportTest).

6.5. `SmtpTransport` MUST close the connection whether the send succeeds or
fails, and MUST NOT connect when the writer refuses the message
(SmtpTransportTest).

## 7. Errors

Every failure is one final class: its private constructor fixes its
`MailCode`, it extends a family base of kariricode/exception and implements
`MailException`, and each named constructor states one rule (ADR-007).
`InvalidMessageException`, `MailConfigurationException`,
`SmtpProtocolException` and `ConnectionFailedException` are interfaces that
take the failures of their block. The README's
[Errors](../../README.md#errors) section lists every code with its class,
family and named constructors. A message MUST NOT contain an address, a
header value, a secret or the text of a server's reply (MailExceptionsTest).

## 8. Conformance

SpecConformanceTest checks §2 and the code rules of the Specification over
`src/`; CodeBlockRegistryTest checks the MAIL row of CODE-BLOCKS.md in the
installed kariricode/exception and the layout of ADR-006.
