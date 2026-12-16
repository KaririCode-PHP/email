# ADR-005 — Scope and the Compatibility Promise

**Status:** Accepted
**Date:** 2026-12-16

## Context

Mail touches many concerns: rendering bodies, queues, rate limits, HTTP
APIs of providers, signatures, persistent connections. A first release that
takes them all on freezes too much too early. KaririCode Specification
4.6.0 §32.3 asks each public type to carry one tier (`@api`,
`@experimental`, `@internal`) and the README to say what a version number
promises, and §17.4 asks for the limits, each with the record that tracks
it.

## Decision

- 1.0.0 holds the message (ADR-001), the writer (ADR-002), the SMTP
  transport (ADR-003), the failover and the in-memory transport (ADR-004).
- Left out, each with where it belongs:
  - HTTP APIs of providers: a `Transport` of the application, or of a
    client package such as kariricode/service-client;
  - templates: the application renders the bodies before building the
    message;
  - queues and retries: kariricode/queue, around `Transport`;
  - rate limits: kariricode/rate-limiter, around `Transport`;
  - DKIM, S/MIME and OpenPGP: the relay, or a later minor release;
  - connection pools, PIPELINING and CHUNKING: a later minor release;
  - SMTPUTF8 and addresses outside ASCII (ADR-001);
  - attachments from a path: the package never opens a file, so it has no
    path to be tricked into (CWE-22);
  - HELO and delivery status notifications (ADR-003).
- 31 types are `@api`. Seven are `@internal`: `Text`, `HeaderEncoder`,
  `MimePart`, `SystemClock`, `Capabilities`, `SmtpSession` and
  `StreamConnection`. No `@api` signature exposes them; the conformance
  suite checks it.
- Within 1.x a release does not remove or rename a type, a public method, a
  public property, a constant or an enum case, and does not change a
  signature in a way that breaks a caller (§32.3).
- The promise also covers the codes of `MailCode`, the outcome each reply
  leads to (ADR-004) and the failures a failover moves on after.
- It does not cover the wording of the messages, the exact bytes the writer
  produces (a fix in folding or encoding may change them, and Message-IDs
  and boundaries are random anyway), or performance.

## Consequences

- DKIM, a pool or a new mechanism can arrive in a minor release, as new
  types or new arguments with defaults.
- A change in which failures a failover moves on after waits for 2.0.0.

## Alternatives Considered

- **Promise the bytes of the output.** Rejected: it would freeze fixes to
  encoding that make messages more portable, and no reader depends on a
  boundary or a fold.
- **`@api` for `SmtpSession`.** Rejected: its shape follows the dialog, and
  freezing it would freeze the order of the commands.
- **Read attachments from paths.** Rejected: the package would need rules
  about which paths it may open, which the application knows better.

## References

- KaririCode Specification 4.6.0 §32.3, §17.2 and §17.4.
- CWE-22.
- kariricode/openapi ADR-005 (the same three tiers).
