# ADR-004 — Delivery Outcomes and Failover

**Status:** Accepted
**Date:** 2026-12-16

## Context

RFC 5321 §4.2.1 splits negative replies in two: 4yz asks the client to try
again later, 5yz refuses for good. One case fits neither: the connection
drops, or the time runs out, after the data and its final dot went out and
before the reply came. The server may have queued the message; sending it
again may deliver it twice (RFC 5321 §4.1.1.4; RFC 1047).

An application needs to know which case it is in to choose between
retrying, giving up and checking first, and a failover must not send a
message twice.

## Decision

- A 4xx reply to any command throws `DeliveryDeferredException`; a 5xx reply
  throws `DeliveryRejectedException`. Both carry the command and the
  server's reply.
- A refused recipient ends the transaction with RSET: the message goes to
  all its recipients or to none. The exception names the recipient by its
  position (2 of 3), not by its address.
- Any failure while the reply to the data is awaited throws
  `DeliveryUncertainException`, with the cause chained. So does a reply that
  neither accepts nor refuses the message, a 3xx code: until 3.0 it counted as
  a failure of the server, and a failover sent the message again.
- A server that cannot be used throws `ConnectionFailedException`,
  `SmtpTimeoutException`, `SmtpProtocolException` or
  `AuthenticationFailedException`; a broken message or setting throws
  `InvalidMessageException` or `MailConfigurationException`.
- `FailoverTransport` tries its transports in order. It moves to the next
  after a deferral or a failure of the server, and stops at once on a
  rejection, an uncertain delivery, a broken message or a broken setting.
  When every transport fails, `AllTransportsFailedException` says how many
  were tried and chains the last failure.
- `send()` returns `SentMessage`: the Message-ID, the envelope sender, the
  envelope recipients and the size of the message.
- `InMemoryTransport` writes each message and keeps the message and its
  bytes, for tests.
- No transport waits or retries on its own.

## Consequences

- A caller retries deferred messages, drops rejected ones and checks
  uncertain ones before sending again; a queue around `Transport` does the
  waiting.
- One refused recipient stops the whole message; the caller removes it and
  sends again, or splits the message.
- A failover never sends a message twice.

## Alternatives Considered

- **Delivery to the recipients the server accepts.** Rejected: the outcome
  would be a list per recipient, and a caller that retries the message would
  deliver it twice to the others.
- **Retries with backoff in the transport.** Rejected: they block the caller
  for minutes and multiply with the retries of a queue.
- **Failover on an uncertain delivery.** Rejected: the first server may have
  the message already.

## References

- RFC 5321 §3.3, §4.1.1.4, §4.2.1 and §4.2.5; RFC 3463; RFC 1047.
- SPEC-001 §6.
