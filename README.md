# KaririCode Email

[![CI](https://github.com/KaririCode-PHP/email/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/email/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/email)](https://packagist.org/packages/kariricode/email)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Immutable email messages, a 7-bit MIME writer and an SMTP transport that always verifies TLS.

A message is checked while it is built, so a line break in a subject or a
header can never reach the server. The writer turns it into RFC 5322 text
that any server accepts, and the transport delivers it over SMTP with the
certificate checked, STARTTLS required before any credential, and an
outcome that says whether to retry, give up, or check before sending again.

## Contents

- [Overview](#overview)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Building a message](#building-a-message)
- [Sending over SMTP](#sending-over-smtp)
- [Outcomes and failover](#outcomes-and-failover)
- [What the writer produces](#what-the-writer-produces)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

Mail code tends to fail in three places: a value with a line break that
becomes a header of its own, a TLS connection that is opened without
checking who answers, and a failure that does not say whether the message
left. This package closes each of them where it starts.

- **Checked when built.** `Address`, `Header`, `Attachment` and `Email` are
  final readonly objects that refuse what RFC 5322 does not allow: an
  address outside the dot-atom form, a header value on two lines, a header
  the writer owns, such as `Bcc` or `From`
  ([ADR-001](docs/adr/ADR-001-an-immutable-message-checked-when-built.md)).
- **7-bit output.** `MimeWriter` writes quoted-printable bodies, base64
  attachments, RFC 2047 encoded words and RFC 2231 filenames, with CRLF line
  ends only, so a server needs no extension to carry the message
  ([ADR-002](docs/adr/ADR-002-seven-bit-mime-output.md)).
- **TLS that is checked.** `SmtpTransport` verifies the certificate and the
  host name on every connection, refuses a server that does not offer
  STARTTLS when the settings ask for it, and sends credentials only over TLS
  or to the same machine ([ADR-003](docs/adr/ADR-003-smtp-with-verified-tls.md)).
- **Outcomes that say what to do.** A delivery fails as deferred (retry
  later), rejected (do not retry), or uncertain (the server took the data
  and did not confirm it); `FailoverTransport` moves to the next server only
  when another server can help
  ([ADR-004](docs/adr/ADR-004-delivery-outcomes-and-failover.md)).
- **One code per failure.** Every exception carries a code of the MAIL
  block, 3900–3999, on a family base of kariricode/exception
  ([ADR-006](docs/adr/ADR-006-exceptions-and-the-mail-code-block.md)).

## Requirements

PHP ^8.4 with `ext-openssl`, `kariricode/exception` ^2.1.2 || ^3.0 (the family
bases and the MAIL block of codes, which 2.1.2 registers) and `psr/clock`
^1.0 (the Date header).

## Installation

```bash
composer require kariricode/email
```

## Usage

Build a message, then hand it to a transport. `InMemoryTransport` keeps
what it is given, which is what a test wants; an application sends with
`SmtpTransport`, shown in [Sending over SMTP](#sending-over-smtp).

```php
use KaririCode\Email\Address;
use KaririCode\Email\Core\Transport\InMemoryTransport;
use KaririCode\Email\Email;

$email = new Email(new Address('orders@example.com', 'Example Store'), 'Your order 1042 has shipped')
    ->withTo(new Address('ana@example.net', 'Ana Souza'))
    ->withText("Hello, Ana.\nYour order 1042 is on its way.")
    ->withHtml('<p>Hello, Ana.</p><p>Your order <b>1042</b> is on its way.</p>');

$transport = new InMemoryTransport();
$sent = $transport->send($email);

echo $sent->messageId, "\n";                                  // <9f2c…@example.com>
echo $sent->bytes, ' bytes, ', count($sent->recipients), " recipient\n";
echo substr_count($transport->messages[0]->raw, "multipart/alternative"), "\n";   // 1
```

## Building a message

`Email` holds the sender, the subject, the recipients in To, Cc and Bcc,
Reply-To, a text body, an HTML body, attachments, headers the application
adds and an envelope sender. Each `with*()` returns a new message; the
original does not change.

```php
use KaririCode\Email\Address;
use KaririCode\Email\Attachment;
use KaririCode\Email\Email;

$receipt = '%PDF-1.7 …';   // the bytes of a file the application built
$logo = "\x89PNG\r\n\x1a\n";

$email = new Email(new Address('no-reply@example.com', 'Example Store'), 'Pedido nº 1042 confirmado')
    ->withTo(new Address('ana@example.net', 'Souza, Ana'))
    ->withCc(new Address('finance@example.com'))
    ->withBcc(new Address('archive@example.com'))
    ->withReplyTo(new Address('support@example.com', 'Support'))
    ->withHtml('<p>Obrigado!</p><img src="cid:logo@example.com" alt="Example Store">')
    ->withText('Obrigado!')
    ->withAttachment(
        Attachment::inline($logo, 'logo@example.com', 'image/png'),
        Attachment::file($receipt, 'recibo nº 1042.pdf', 'application/pdf'),
    )
    ->withHeader('X-Campaign', 'order-shipped')
    ->withEnvelopeSender(new Address('bounces@example.com'));

var_dump(count($email->recipients()));   // int(3): To, Cc and Bcc, each mailbox once
var_dump($email->sender()->address);     // string(19) "bounces@example.com"
```

| Part | Accepts | Refuses |
|---|---|---|
| `Address` | an ASCII dot-atom local part of at most 64 octets, a domain of DNS labels, 254 octets in all; a display name of at most 256 bytes of UTF-8 | a quoted local part, an address literal, a name with a control character |
| `Email` subject | UTF-8 on one line | a line break, a control character, invalid UTF-8 |
| `Email` bodies | UTF-8 text, line breaks of any kind (written as CRLF) | invalid UTF-8 |
| `Header` | a name of 1–76 printable ASCII characters but the colon; a value of at most 900 bytes of UTF-8 on one line | the fields the writer owns: `Bcc`, `Cc`, `Content-*`, `Date`, `From`, `Message-ID`, `MIME-Version`, `Reply-To`, `Return-Path`, `Sender`, `Subject`, `To` |
| `Attachment` | content as bytes; a filename of 1–255 bytes of UTF-8; a type/subtype; a Content-ID `left@right` for an inline part | a path separator or a control character in a filename, `.` or `..`, a type with parameters, two inline parts with one Content-ID |

Recipients are kept once per mailbox: the domain is compared without case,
the local part as written. `Bcc` addresses go to the server as recipients
and never into the message.

## Sending over SMTP

`SmtpSettings` names the server and how to reach it; three factories cover
the usual setups.

| Factory | Port | Encryption | Credentials |
|---|---|---|---|
| `SmtpSettings::submission($host, $credentials)` | 587 | STARTTLS, required | sent after TLS |
| `SmtpSettings::implicitTls($host, $credentials)` | 465 | TLS from the first byte | sent over TLS |
| `SmtpSettings::unencrypted($host, $port)` | 25 | none | none: a local relay or a test catcher |

```php
// illustrative — needs an SMTP server and real credentials
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Core\Smtp\SmtpTransport;

$transport = new SmtpTransport(SmtpSettings::submission(
    'smtp.example.com',
    SmtpCredentials::password('orders@example.com', (string) getenv('SMTP_PASSWORD')),
));

$sent = $transport->send($email);   // the Message-ID, the envelope and the size
```

The constructor takes the rest: `timeoutSeconds` (30 by default, at most
600) for the connection and each reply, `localDomain` for EHLO, and
`caFile` to trust a private certificate authority. Credentials are a
password, sent with PLAIN or LOGIN, or an OAuth 2.0 access token, sent with
XOAUTH2 as Gmail and Microsoft 365 ask:

```php
// illustrative — the token comes from the provider's OAuth 2.0 flow
use KaririCode\Email\Core\Smtp\Encryption;
use KaririCode\Email\Core\Smtp\SmtpCredentials;
use KaririCode\Email\Core\Smtp\SmtpSettings;

$settings = new SmtpSettings(
    host: 'smtp.gmail.com',
    port: 587,
    encryption: Encryption::StartTls,
    credentials: SmtpCredentials::oauth2('orders@example.com', $accessToken),
    timeoutSeconds: 15.0,
    localDomain: 'app1.example.com',
);
```

Each `send()` opens a connection, sends one message and closes it. The
secret inside `SmtpCredentials` is wrapped in `SensitiveParameterValue`: it
stays out of `var_dump()`, `print_r()`, `var_export()` and stack traces, and
the object refuses to be serialized.

## Outcomes and failover

`send()` returns a `SentMessage` once the server confirms the message. A
failure says what the caller can do:

| Exception | When | What to do |
|---|---|---|
| `DeliveryDeferredException` | a 4xx reply: the server asks to try later | retry later, with the same message |
| `DeliveryRejectedException` | a 5xx reply: the server refused a recipient, the sender or the message | do not retry; `$e->reply` says why |
| `DeliveryUncertainException` | the data went out and no reply came | check before sending again: the message may have arrived |
| `ConnectionFailedException`, `SmtpTimeoutException`, `SmtpProtocolException`, `AuthenticationFailedException` | the server could not be used | try another server, or later |
| `InvalidMessageException`, `MailConfigurationException` | the message or the settings are wrong | fix the code or the configuration |

`FailoverTransport` tries its transports in order and moves on after a
deferral or a failure of the server (the first and fourth rows); a rejected
or uncertain delivery, or a broken message, stops it at once, since another
server would change nothing or would send the message twice.

```php
// illustrative — two submission servers, the second used when the first cannot be
use KaririCode\Email\Core\Smtp\SmtpSettings;
use KaririCode\Email\Core\Smtp\SmtpTransport;
use KaririCode\Email\Core\Transport\FailoverTransport;

$transport = new FailoverTransport(
    new SmtpTransport(SmtpSettings::submission('smtp.primary.example', $credentials)),
    new SmtpTransport(SmtpSettings::submission('smtp.backup.example', $credentials)),
);
```

When every transport fails, `AllTransportsFailedException` says how many
were tried and chains the last failure.

## What the writer produces

`MimeWriter` turns an `Email` into the bytes a server receives:

- **Header.** `Date` from a PSR-20 clock, a random `Message-ID` on the
  sender's domain, `From`, `Reply-To`, `To`, `Cc` (or
  `To: undisclosed-recipients:;` when there are only Bcc recipients),
  `Subject`, `MIME-Version`, then the application's headers. Text outside
  ASCII becomes RFC 2047 encoded words, and lines fold at 78 characters.
- **Body.** One body is a single part; a text and an HTML body become
  `multipart/alternative`, inline parts wrap it in `multipart/related`, and
  files wrap the rest in `multipart/mixed`. Bodies are quoted-printable,
  attachments base64 in lines of 76 characters.
- **Lines.** Every line ends in CRLF and keeps under 998 octets; a body's
  bare CR or LF becomes CRLF before encoding, so no line end can surprise a
  server (SMTP smuggling).
- **Size.** 25 MiB at most by default (`new MimeWriter($maxBytes)`), checked
  before and after encoding; the transport also honours the server's SIZE.

```php
use KaririCode\Email\Address;
use KaririCode\Email\Core\Mime\MimeWriter;
use KaririCode\Email\Email;

$message = new MimeWriter()->write(
    new Email(new Address('a@example.com'), 'Olá')
        ->withTo(new Address('b@example.com'))
        ->withText("Linha 1\nLinha 2 "),
);

echo str_contains($message->raw, "Subject: =?UTF-8?B?T2zDoQ==?=\r\n") ? 'encoded' : 'plain', "\n";   // encoded
echo str_ends_with($message->raw, "Linha 2=20\r\n") ? 'no trailing space' : 'trailing space', "\n";  // no trailing space
```

## Limits

- One connection per message: no connection pool, no PIPELINING, no
  CHUNKING. A batch of messages opens one connection each
  ([ADR-005](docs/adr/ADR-005-scope-and-the-compatibility-promise.md)).
- ASCII addresses only: no SMTPUTF8, no quoted local parts, no address
  literals. A domain outside ASCII must be given in its A-label form
  (`xn--…`) ([ADR-001](docs/adr/ADR-001-an-immutable-message-checked-when-built.md)).
- No DKIM signing, S/MIME or OpenPGP; sign at the relay, or in an
  application layer above this package
  ([ADR-005](docs/adr/ADR-005-scope-and-the-compatibility-promise.md)).
- No HTTP API providers (SendGrid, Amazon SES, Postmark…), templates, queue
  or rate limiting: other packages cover those, and `Transport` is the
  seam where one plugs in
  ([ADR-005](docs/adr/ADR-005-scope-and-the-compatibility-promise.md)).
- Attachments are content, never paths: the application reads the file it
  chose ([ADR-005](docs/adr/ADR-005-scope-and-the-compatibility-promise.md)).
- EHLO only, no fallback to HELO; delivery status notifications are not
  requested ([ADR-003](docs/adr/ADR-003-smtp-with-verified-tls.md)).
- The whole message is built in memory before it is sent, so the size
  limit bounds the memory a send takes
  ([ADR-002](docs/adr/ADR-002-seven-bit-mime-output.md)).
- `FailoverTransport` does not wait or retry; a deferred message comes back
  to the caller, whose queue decides when to try again
  ([ADR-004](docs/adr/ADR-004-delivery-outcomes-and-failover.md)).

## Architecture

| Path | Files | Role |
|---|---|---|
| `src` | 6 | `Email`, `Address`, `Header`, `Attachment`, `SentMessage`, and the internal rules of `Text` |
| `src/Core/Mime` | 5 | `MimeWriter`, `MimeMessage`, and the internal `HeaderEncoder`, `MimePart`, `SystemClock` |
| `src/Core/Smtp` | 12 | `SmtpTransport`, `SmtpSettings`, `SmtpCredentials`, `SmtpReply`, `Encryption`, `AuthMechanism`, `Connector` and `Connection` with their stream versions, and the internal `SmtpSession`, `Capabilities` |
| `src/Core/Transport` | 3 | `Transport`, `FailoverTransport`, `InMemoryTransport` |
| `src/Exception` | 45 | `MailCode`, `MailException`, the four interfaces of the blocks and 39 exceptions |
| `tests` | 30 | Unit, Integration (a PHP SMTP server in a child process, plain and TLS), Conformance |

Details: [docs/README.md](docs/README.md). Quality gates and measured
results: [QD-V480](docs/quality/QD-V480-COMPLIANCE.md). Working on the
package: [CONTRIBUTING.md](CONTRIBUTING.md). Security policy:
[SECURITY.md](SECURITY.md).

## Ecosystem

```text
application ── Email ─▶ Transport::send()
                          ├─ SmtpTransport ─▶ MimeWriter ─▶ SmtpSession ─▶ StreamConnector ─▶ SMTP server
                          ├─ FailoverTransport ─▶ [SmtpTransport, SmtpTransport, …]
                          └─ InMemoryTransport (tests)
kariricode/exception ^2.1.2 || ^3.0   family bases · MAIL 3900–3999
psr/clock ^1.0                the Date header
```

The package depends on nothing else of KaririCode. A queue that retries
deferred messages, a template engine that renders bodies, or a client of an
HTTP mail API sit around it: the first two call `Transport`, the last one
can implement it.

## Errors

Codes come from block 3900–3999, which CODE-BLOCKS.md of
`kariricode/exception` registers for kariricode/email under the prefix MAIL.
`$e->errorCode` is the `MailCode` case and `getCode()` its integer;
messages start with `[MAIL_39xx]` and name the part, the setting or the
SMTP command at fault, never an address, a header value or a secret
(Specification E-047). Every failure is one final class, whose private
constructor fixes its code, on the kariricode/exception base of its family;
each named constructor states one rule, and what varies is typed data on
the failure (`$header`, `$contentId`, `$bytes`, `$limit`, `$reply`, …).
Every exception implements `MailException`; `InvalidMessageException`,
`MailConfigurationException`, `SmtpProtocolException` and
`ConnectionFailedException` take the failures of their block
([ADR-006](docs/adr/ADR-006-exceptions-and-the-mail-code-block.md),
[ADR-007](docs/adr/ADR-007-one-class-per-failure.md)).

| Code | `MailCode` case | Exception (family) | Named constructors | Meaning |
|---|---|---|---|---|
| MAIL-3900 | `InvalidAddress` | `InvalidAddressException` (Validation) | `malformed` | an address outside the dot-atom form or its lengths |
| MAIL-3901 | `InvalidDisplayName` | `InvalidDisplayNameException` (Validation) | `malformed` | a display name with a control character, not UTF-8, or over 256 bytes |
| MAIL-3902 | `InvalidHeaderName` | `InvalidHeaderNameException` (Validation) | `malformed` | a header name outside 1–76 printable ASCII characters, or with a colon |
| MAIL-3903 | `InvalidHeaderValue` | `InvalidHeaderValueException` (Validation) | `forHeader` | a header value on more than one line, with a control character, or over 900 bytes |
| MAIL-3904 | `ReservedHeader` | `ReservedHeaderException` (Validation) | `named` | a header the writer owns, such as `Bcc` |
| MAIL-3905 | `InvalidSubject` | `InvalidSubjectException` (Validation) | `malformed` | a subject on more than one line or not UTF-8 |
| MAIL-3906 | `InvalidBody` | `InvalidBodyException` (Validation) | `textNotUtf8`, `htmlNotUtf8` | a body that is not UTF-8 |
| MAIL-3907 | `InvalidFilename` | `InvalidFilenameException` (Validation) | `malformed` | a filename with a path separator or a control character, or `.`, `..` |
| MAIL-3908 | `InvalidContentType` | `InvalidContentTypeException` (Validation) | `malformed` | a content type that is not type/subtype |
| MAIL-3909 | `InvalidContentId` | `InvalidContentIdException` (Validation) | `malformed` | a Content-ID that is not `left@right` |
| MAIL-3910 | `DuplicateContentId` | `DuplicateContentIdException` (Validation) | `shared` | two inline parts with one Content-ID |
| MAIL-3911 | `NoRecipients` | `NoRecipientsException` (Validation) | `inMessage` | a message without To, Cc or Bcc |
| MAIL-3912 | `NoBody` | `NoBodyException` (Validation) | `inMessage` | a message without a text or an HTML body |
| MAIL-3913 | `MessageTooLarge` | `MessageTooLargeException` (Validation) | `beyondServerLimit`, `beyondWriterLimit` | a message over the writer's limit or the server's SIZE |
| MAIL-3920 | `InvalidHost` | `InvalidHostException` (Configuration) | `malformed` | a host that is neither a host name nor an IP address |
| MAIL-3921 | `InvalidPort` | `InvalidPortException` (Configuration) | `outOfRange` | a port outside 1–65535 |
| MAIL-3922 | `InvalidTimeout` | `InvalidTimeoutException` (Configuration) | `outOfRange` | a timeout of 0 or less, or over 600 seconds |
| MAIL-3923 | `InvalidLocalDomain` | `InvalidLocalDomainException` (Configuration) | `malformed` | an EHLO domain that is neither a host name nor an address literal |
| MAIL-3924 | `PlaintextAuthentication` | `PlaintextAuthenticationException` (Configuration) | `withoutTls` | credentials without TLS to a host that is not this machine |
| MAIL-3925 | `NoTransports` | `NoTransportsException` (Configuration) | `inFailover` | a failover without a transport |
| MAIL-3926 | `NoCommonMechanism` | `NoCommonMechanismException` (Configuration) | `withServer` | a server that offers no mechanism the credentials support |
| MAIL-3927 | `InvalidLimit` | `InvalidLimitException` (Configuration) | `belowMinimum` | a writer limit under 1024 bytes |
| MAIL-3928 | `InvalidCredentials` | `InvalidCredentialsException` (Configuration) | `malformed` | an empty username or secret, or one with a control character |
| MAIL-3929 | `InvalidCaFile` | `InvalidCaFileException` (Configuration) | `malformed` | an empty CA file path, or one with a control character |
| MAIL-3930 | `MalformedReply` | `MalformedReplyException` (Protocol) | `line` | a reply line that does not start with a code of 200–599 |
| MAIL-3931 | `ReplyTooLong` | `ReplyTooLongException` (Protocol) | `tooManyLines`, `lineTooLong` | a reply of more than 100 lines, or a line over 2048 bytes |
| MAIL-3932 | `InconsistentReply` | `InconsistentReplyException` (Protocol) | `codes` | the lines of one reply with different codes |
| MAIL-3933 | `UnexpectedReply` | `UnexpectedReplyException` (Protocol) | `toCommand` | a code RFC 5321 does not allow after a command |
| MAIL-3940 | `ConnectFailed` | `ConnectFailedException` (Runtime) | `withError` | no connection to the host and port |
| MAIL-3941 | `TlsFailed` | `TlsFailedException` (Runtime) | `handshake` | a handshake that failed, or a certificate that does not check out |
| MAIL-3942 | `StartTlsUnavailable` | `StartTlsUnavailableException` (Runtime) | `notOffered` | a server without STARTTLS when the settings require it |
| MAIL-3943 | `GreetingRefused` | `GreetingRefusedException` (Runtime) | `withReply` | a greeting other than 220 |
| MAIL-3944 | `ConnectionLost` | `ConnectionLostException` (Runtime) | `closedByServer` | the connection closed mid-session |
| MAIL-3950 | `AuthenticationRejected` | `AuthenticationFailedException` (Unauthenticated) | `rejected` | credentials the server refused |
| MAIL-3955 | `TimedOut` | `SmtpTimeoutException` (DeadlineExceeded) | `after` | no reply within the timeout |
| MAIL-3960 | `Deferred` | `DeliveryDeferredException` (Runtime) | `byReply` | a 4xx reply to a command |
| MAIL-3965 | `Rejected` | `DeliveryRejectedException` (Validation) | `byReply`, `recipient` | a 5xx reply to a command or a recipient |
| MAIL-3970 | `Uncertain` | `DeliveryUncertainException` (Runtime) | `afterData` | the data sent and no reply after it |
| MAIL-3975 | `AllTransportsFailed` | `AllTransportsFailedException` (Runtime) | `after` | every transport of a failover failed |

```php
use KaririCode\Email\Address;
use KaririCode\Email\Email;
use KaririCode\Email\Exception\MailCode;
use KaririCode\Email\Exception\MailException;

try {
    new Email(new Address('a@example.com'), "Hello\r\nBcc: everyone@example.org");
} catch (MailException $e) {
    var_dump($e->errorCode === MailCode::InvalidSubject);   // bool(true)
    echo $e->getMessage(), "\n";   // [MAIL_3905] The subject must be valid UTF-8 on one line, without control characters.
}
```

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and
ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record,
measured on the CI run of the revision, is
[QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | MAIL 3900–3999 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 64 public types tagged `@api` are covered: within 3.x, a release does
not remove or rename a type, a public method, a public property, a
constant or an enum case, and does not change a signature in a way that
breaks a caller (KaririCode Specification 4.6 §32.3). The 7 types tagged
`@internal` are implementation: other packages do not use them, and they
may change in any release. The promise also covers the codes of `MailCode`
and the outcome each SMTP reply leads to. Message texts, the exact bytes
the writer produces, and performance are not part of it
([ADR-005](docs/adr/ADR-005-scope-and-the-compatibility-promise.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`): `devkit.php` pins them, `devkit.lock` locks what they install,
and they run the configs committed at the root; nothing is in
`require-dev`. Install kcode 1.14.2 once, on PHP 8.4, then:

```bash
composer install    # the runtime dependencies, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan
composer sbom       # CycloneDX 1.5 to sbom.cdx.json
```

| Composer script | Runs | Checks |
|---|---|---|
| `cs-check`, `cs-fix` | `kcode cs:fix --check`, `kcode cs:fix` | PER Coding Style 3.0 |
| `phpstan` | `kcode run phpstan analyse` | PHPStan at level max, no baseline |
| `psalm` | `kcode run psalm` | Psalm at error level 1, no baseline |
| `complexity` | `kcode complexity` | the budgets of Spec §13 |
| `perf-audit` | `kcode perf:audit` | the loops of Spec §13.3 |
| `test`, `test-unit`, `test-integration`, `test-conformance` | `kcode test` | every suite, or one |
| `mutation` | `kcode run infection` | MSI and covered MSI of at least 80% |
| `check` | the scripts above, in CI order | every gate |
| `security` | `composer audit` of both locks, `kcode secret:scan` | advisories and secrets |
| `sbom` | `kcode sbom` | a CycloneDX 1.5 SBOM |
| `assure` | `kcode assure` | the gates of `check` and the dependency audit, as one decision |

The integration suite starts a PHP SMTP server in a child process and makes
a self-signed certificate for each run; it needs `proc_open` and a loopback
interface, nothing else. `kcode spec:check` checks `composer.json` and the
root configs against the Specification, `kcode docs:examples:run` runs the
PHP examples of this README, and `kcode docs:verify`, `docs:lint` and
`docs:references` check the documentation, its links and their anchors.

## Documentation

- [SPEC-001: kariricode/email 2.0.0](docs/spec/SPEC-001-email.md)
- [Architecture decision records](docs/adr) (6)
- [QD-V480-COMPLIANCE: kariricode/email](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/email](docs/quality/QD-V460-COMPLIANCE.md)
- [KaririCode\Email — Documentation](docs/README.md)

## Security

Header injection has no way in: every text that reaches a header is checked
on one line, and the writer owns the fields that address a message. The
certificate and host name are verified on every TLS connection, a
STARTTLS-only setting never falls back to plain text, and credentials go
only over TLS or to the same machine (ASVS 5.0 V1.3.11, V12.3.2). See
[SECURITY.md](SECURITY.md) for the threat model.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/email/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
