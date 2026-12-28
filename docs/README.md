# KaririCode\Email — Documentation

Where each decision about `kariricode/email` is written down, and how to verify it. The package follows KaririCode Specification 4.11.0 and ARFA 1.3 level 1, writes RFC 5322 messages with MIME, and sends them over SMTP (RFC 5321) with TLS.

## Architecture

```text
   application
       │ new Email(...)->withTo(...)->withText(...)        Address · Header · Attachment
       ▼                                                   checked when built          ADR-001
   ┌────────────────────────────────────────────────────────────────────────────────┐
   │ Transport::send(Email): SentMessage                                            │  ADR-004
   │   SmtpTransport · FailoverTransport · InMemoryTransport                        │
   └──────────┬─────────────────────────────────────────────────────────────────────┘
              │ SmtpTransport
   ┌──────────▼───────────────────┐   raw message, 7-bit, CRLF only
   │ Mime\MimeWriter               │   QP bodies · base64 files · RFC 2047 words   ADR-002
   │   HeaderEncoder · MimePart    │   alternative ⊂ related ⊂ mixed · ≤ maxBytes
   └──────────┬───────────────────┘
   ┌──────────▼───────────────────┐   greeting · EHLO · STARTTLS · EHLO · AUTH
   │ Smtp\SmtpSession              │   MAIL · RCPT… · DATA · dot-stuffed data · QUIT  ADR-003
   │   Capabilities · SmtpReply    │   replies: 2xx–5xx, ≤ 100 lines, ≤ 2048 bytes
   └──────────┬───────────────────┘
   ┌──────────▼───────────────────┐
   │ Smtp\StreamConnector          │   tcp:// or tls://, verify_peer, verify_peer_name,
   │   StreamConnection            │   SNI, TLS 1.2+, timeout on every read and write
   └──────────────────────────────┘
   errors → MailException: one class per code on six families, [MAIL_39xx]  (ADR-006, ADR-007)
   outcomes → deferred (4xx) · rejected (5xx) · uncertain (no reply after the data)  (ADR-004)
```

## Documents

| Document | Question it answers |
|---|---|
| [ADR-001](adr/ADR-001-an-immutable-message-checked-when-built.md) | Why a message is a set of final readonly objects that refuse what RFC 5322 does not allow, and what they refuse |
| [ADR-002](adr/ADR-002-seven-bit-mime-output.md) | Why the writer always produces 7-bit text with CRLF line ends, and how each part is encoded |
| [ADR-003](adr/ADR-003-smtp-with-verified-tls.md) | How the SMTP dialog runs, why TLS is always verified and STARTTLS never optional, which mechanisms authenticate |
| [ADR-004](adr/ADR-004-delivery-outcomes-and-failover.md) | Which outcome each reply leads to, and when a failover moves to the next server |
| [ADR-005](adr/ADR-005-scope-and-the-compatibility-promise.md) | What the package leaves out, and what a release may not change |
| [ADR-006](adr/ADR-006-exceptions-and-the-mail-code-block.md) | Which family each exception belongs to, and how the MAIL block is laid out |
| [ADR-007](adr/ADR-007-one-class-per-failure.md) | Why each code has its own final class and each rule its own named constructor, and which names a catch keeps |
| [SPEC-001](spec/SPEC-001-email.md) | Normative behaviour: the types, the rules of the message, the output of the writer, the SMTP dialog, the outcomes |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 3.1.0 against Specification 4.11.0 |
| [QD-V480](quality/QD-V480-COMPLIANCE.md) | Specification 4.8.1 gate evidence, with its status |
| [QD-V460](quality/QD-V460-COMPLIANCE.md) | Specification 4.6.0 gate evidence, with its status |
| [SECURITY](../SECURITY.md) | How to report a vulnerability; the threat model and the ASVS map |

## ARFA 1.3 — declared level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable State | met | the message, the settings, the writer and the transports are `final readonly`; `StreamConnection` holds an open socket and `InMemoryTransport` the outbox of a test, the two exceptions SpecConformanceTest allows |
| P2 Reactive Flow | level 2 | not in this package: a send is one blocking exchange; a queue around `Transport` makes it asynchronous |
| P3 Adaptive Context | level 2 | not in this package |
| P4 Protocol Agnosticism | met | the message and the writer know no transport; SMTP lives under `src/Core/Smtp` behind `Transport`, and another protocol, such as an HTTP mail API, implements the same interface |
| P5 Continuous Observability | not applicable | recommended at level 1; the package exports no telemetry, but every failure carries a code and the server's reply, and `SentMessage` returns the Message-ID and the size for the application to record |

## Layout

```text
kariricode-email/
├── src/
│   ├── Email.php, Address.php, Header.php, Attachment.php, SentMessage.php, Text.php
│   ├── Exception/        MailCode, MailException, four interfaces and 39 exceptions
│   └── Core/
│       ├── Mime/         MimeWriter, MimeMessage, HeaderEncoder, MimePart, SystemClock
│       ├── Smtp/         SmtpTransport, SmtpSettings, SmtpCredentials, SmtpSession, the stream connector
│       └── Transport/    Transport, FailoverTransport, InMemoryTransport
├── tests/
│   ├── Unit/             one test class per part; the SMTP session against scripted replies
│   ├── Integration/      the transport against a PHP SMTP server in a child process: plain, STARTTLS, implicit TLS
│   ├── Conformance/      the Specification rules over src/, the code block registry
│   └── Support/          the test server, its certificate, scripted connections and messages
└── docs/                 ADRs, SPEC-001, the quality record
```
