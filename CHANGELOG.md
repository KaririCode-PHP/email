# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Security

- A STARTTLS connection ends with `TlsFailedException` (MAIL_3941) before the
  handshake when the server's side sends anything between its reply and the
  handshake (RFC 3207 §6). Every earlier version is affected with
  `Encryption::StartTls`, the default; `Encryption::Implicit` is not.

### Fixed

- A recipient answered with a code that is neither 250, 251, 4xx nor 5xx ends
  in `UnexpectedReplyException` (MAIL_3933), as SPEC-001 §6.1 says, and no
  longer in `DeliveryRejectedException`.
- A server that answers the message data with a 3xx code ends the send in
  `DeliveryUncertainException` (MAIL_3970), and no longer in
  `UnexpectedReplyException`. `FailoverTransport` therefore stops: it sent the
  message again through the next server, although the first may have taken it.

### Changed

- `composer.json` declares the error code range, MAIL 3900–3999, in
  `extra.kariricode.error-code-range`.

- The tests that inject a fault into a security path are in the group
  `fail-closed`, which `composer security` runs.

- Allow kariricode/exception 3.x alongside the supported 2.x versions.

- Adopt signed KaririCode DevKit 1.14.2 and its first-party cognitive complexity rule
  (Specification 4.10.3, §13, E-099), replacing the abandoned dependency without
  changing the remaining locked tools or existing quality thresholds. No runtime
  changes.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101). *Limits* says what one refused
  recipient, a second send and an unencrypted server mean.

## [3.0.0] — 2026-12-18

Conformance with KaririCode Specification 4.8.1: one final class per
failure and one named constructor per rule (ADR-007). Codes, families and
messages keep their meaning.

### Changed

- **Breaking:** each `MailCode` case has its own final class, whose private
  constructor fixes the code: 33 classes replace the shared
  `InvalidMessageException` (3900–3913), `MailConfigurationException`
  (3920–3929), `SmtpProtocolException` (3930–3933) and
  `ConnectionFailedException` (3940–3944), which become interfaces of
  `MailException`, so a `catch` of them keeps working. The README maps
  every code to its class and named constructors.
- **Breaking:** no named constructor takes a part of its message:
  `invalidBody($part)` is `InvalidBodyException::textNotUtf8()` or
  `htmlNotUtf8()`, and `tooLarge($bytes, $limit, $limitOf)` is
  `MessageTooLargeException::beyondServerLimit()` or `beyondWriterLimit()`.
- What varies is typed data on the failure: `$header`, `$contentId`,
  `$bytes`, `$limit`, `$minimum`, `$command`, `$replyCode`, `$error`; the
  reply of a refused greeting is `GreetingRefusedException::$reply`.
- Tests carry `#[Test]` and no `test` prefix (§19.8); `ExceptionShapeTest`
  and `TestNamesTest` check §8.4 and §19.8.

### Added

- Devkit 1.9.0 in CI, pinned by its SHA-256.

## [2.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 1.x | 2.0 |
  |---|---|
  | `KaririCode\Email\Mime\` | `KaririCode\Email\Core\Mime\` |
  | `KaririCode\Email\Smtp\` | `KaririCode\Email\Core\Smtp\` |
  | `KaririCode\Email\Transport\` | `KaririCode\Email\Core\Transport\` |

- The tests mirror the new folders.
- The lock moves to kariricode/exception 2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31 on every run; the §30 rule moves out of
  `SpecConformanceTest` into `NamedArgumentsTest.php`, where every package
  keeps it.

## [1.0.1] — 2026-12-16

### Fixed

- Every method call, static call and `new` with three or more arguments
  names them, as Specification 4.6.0 §30 asks: 37 calls in the message and
  its attachments, the MIME writer, the SMTP session, settings and
  transport, the in-memory transport and four exceptions. No behaviour
  changes.
- `SpecConformanceTest` checks the rule over `src/`, with the PHP parser
  the toolchain installs.

## [1.0.0] — 2026-12-16

First release.

### Added

- `Email`, `Address`, `Header` and `Attachment`: final readonly objects that
  refuse, when built, what RFC 5322 does not allow, and every line break
  that could reach a header (ADR-001).
- `MimeWriter` and `MimeMessage`: 7-bit RFC 5322 messages with
  quoted-printable bodies, base64 attachments, RFC 2047 encoded words and
  RFC 2231 filenames, nested as `multipart/alternative`, `related` and
  `mixed`, with CRLF line ends only and a size limit (ADR-002).
- `SmtpTransport`, `SmtpSettings`, `SmtpCredentials`, `StreamConnector`:
  SMTP submission with the certificate and the host name always verified,
  STARTTLS required or TLS from the first byte, AUTH with PLAIN, LOGIN or
  XOAUTH2, the server's SIZE, and a timeout on every read and write
  (ADR-003).
- `Transport`, `FailoverTransport`, `InMemoryTransport` and `SentMessage`;
  deferred, rejected and uncertain outcomes (ADR-004).
- `MailCode`, `MailException` and ten exceptions on six families of
  kariricode/exception: block 3900–3999 under the prefix MAIL (ADR-006).
- ADR-001 to ADR-006, SPEC-001, the documentation index, the quality record
  QD-V460-COMPLIANCE, SECURITY.md with the threat model and the ASVS map.

[Unreleased]: https://github.com/KaririCode-PHP/email/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/KaririCode-PHP/email/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/email/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/email/releases/tag/v1.0.0
