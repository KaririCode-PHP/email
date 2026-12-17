# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/KaririCode-PHP/email/compare/v1.0.0...HEAD
[1.0.1]: https://github.com/KaririCode-PHP/email/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/email/releases/tag/v1.0.0
