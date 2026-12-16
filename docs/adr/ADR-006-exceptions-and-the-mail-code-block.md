# ADR-006 — Exceptions and the MAIL Code Block

**Status:** Accepted
**Date:** 2026-12-16

## Context

KaririCode Specification 4.6 §8.4 identifies a failure by its
kariricode/contract exception family plus a code that belongs to one
component. kariricode/exception keeps the registry of code blocks,
CODE-BLOCKS.md, and the family bases, which carry the code in the message:
`[MAIL_3965] ...`. Sending mail fails in ways of different natures: a
message built from bad input, a wrong setting, a server that breaks the
protocol, a network that fails, credentials refused, a server too slow.

## Decision

- The package holds block 3900–3999 under the prefix MAIL, claimed in
  kariricode/exception 2.1.2: 3900–3919 the message and its parts,
  3920–3929 the settings of a transport, 3930–3939 the SMTP dialog,
  3940–3949 the connection, 3950–3999 the outcome of a delivery.
- `MailCode` is the code table; a code is stable API.
- Ten exceptions on six family bases of kariricode/exception:
  `InvalidMessageException` and `DeliveryRejectedException` (Validation),
  `MailConfigurationException` (Configuration), `SmtpProtocolException`
  (Protocol), `ConnectionFailedException`, `DeliveryDeferredException`,
  `DeliveryUncertainException` and `AllTransportsFailedException`
  (Runtime), `AuthenticationFailedException` (Unauthenticated) and
  `SmtpTimeoutException` (DeadlineExceeded). All are final, built only by
  named constructors, and implement the marker `MailException`, which
  exposes `$errorCode`.
- Messages name the part, the setting or the SMTP command at fault, and the
  reply code with its enhanced code, never an address, a header value, a
  secret or the text of the server's reply, which often repeats an address
  (Specification E-047). The reply travels on the exception for an
  application that decides to log it.
- The conformance suite reads CODE-BLOCKS.md from the installed
  kariricode/exception and checks the block, the prefix and the layout.

## Consequences

- A caller catches `MailException` for every failure of the package, or a
  family to map failures at an edge: a rejected recipient is the caller's
  input, a broken setting the server's own fault.
- kariricode/exception ^2.1.2 is the floor: earlier releases lack the MAIL
  row the conformance suite reads.

## Alternatives Considered

- **One exception with many codes.** Rejected: the family is what an edge
  reads, and the failures of this package belong to six of them.
- **The server's text in the message.** Rejected: it carries addresses and
  sometimes more into every log that records the message.

## References

- KaririCode Specification 4.6 §8.4 and E-047.
- kariricode/exception CODE-BLOCKS.md and ADR-002 (the registry).
- kariricode/openapi ADR-006 (one block per component).
