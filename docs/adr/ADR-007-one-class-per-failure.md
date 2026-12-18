# ADR-007 — One Final Class per Failure

**Status:** Accepted; amends ADR-006 (the block, the families and the codes stay)
**Date:** 2026-12-18

## Context

ADR-006 put the 40 codes of block 3900–3999 on ten exceptions: four of
them served several codes each, `InvalidMessageException` fourteen,
`MailConfigurationException` ten, `ConnectionFailedException` five and
`SmtpProtocolException` four, and their constructors took the code. Two
named constructors carried a part of their message as text:
`invalidBody($part)` and `tooLarge($bytes, $limit, $limitOf)`.

KaririCode Specification 4.8.1 §8.4 asks for one final class per failure
whose private constructor fixes its code (E-073), and one named
constructor per rule with no parameter that carries the text of the
message (E-074).

## Decision

- Each `MailCode` case has one final class: 33 new classes for the codes
  of the four shared exceptions, beside the six that already had one code.
  A class names its failure (`InvalidAddressException`,
  `NoRecipientsException`, `GreetingRefusedException`), and each named
  constructor states one rule (`InvalidAddressException::malformed()`,
  `ReplyTooLongException::lineTooLong()`).
- The text parameters go: an invalid body is
  `InvalidBodyException::textNotUtf8()` or `htmlNotUtf8()`, a message too
  large `MessageTooLargeException::beyondServerLimit()` or
  `beyondWriterLimit()`.
- What varies is typed data on the failure, written once by its named
  constructor: `$header`, `$contentId`, `$bytes` and `$limit`,
  `$minimum`, `$command` and `$replyCode`, `$error`, `$reply`.
- `InvalidMessageException`, `MailConfigurationException`,
  `SmtpProtocolException` and `ConnectionFailedException` stay as
  interfaces of `MailException`, so a `catch` of them keeps working.

## Consequences

- `catch` of the names of 2.x keeps working; the named constructors of
  2.x and `new` do not. The README maps each one.
- A test can tell the failures apart by class, without the code.
- `$reply` lives only on `GreetingRefusedException`, the one connection
  failure that has a reply.

## Alternatives Considered

| Alternative | Why not |
|---|---|
| Keep the shared classes and a constructor per code | a class fixes one code (E-073) |
| One class per rule | the code names the failure; its rules share its code and its data |
| Keep `$part` and `$limitOf` as text | the caller would write part of the message (E-074) |

## References

- KaririCode Specification 4.8.1 §8.4, E-073, E-074.
- ADR-006 (the block, the families and the codes).
