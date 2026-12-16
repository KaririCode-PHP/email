# ADR-003 — SMTP with Verified TLS

**Status:** Accepted
**Date:** 2026-12-16

## Context

Message submission runs on port 587 with STARTTLS (RFC 6409, RFC 3207) or
on port 465 with TLS from the first byte, which RFC 8314 prefers. With
STARTTLS, an attacker on the path can remove the keyword from the EHLO
reply; a client that then goes on in plain text sends its credentials in
the clear (STARTTLS stripping). Mail clients often disable certificate
checks to reach a server with a private certificate, which leaves the
connection open to anyone on the path (CWE-295).

A server's replies are input too: a reply of thousands of lines, or a line
without an end, can hold a client forever.

## Decision

- `Encryption::StartTls` (the default) requires STARTTLS: a server that
  does not offer it is left before any credential, with
  `ConnectionFailedException` (MAIL_3942). After the upgrade the client says
  EHLO again and uses only the capabilities the server lists over TLS.
- `Encryption::Implicit` opens TLS before the greeting.
  `Encryption::None` never sends STARTTLS, and `SmtpSettings` refuses
  credentials with it unless the host is this machine (localhost,
  127.0.0.0/8, ::1).
- Every TLS connection verifies the certificate chain and the host name
  (`verify_peer`, `verify_peer_name`, `peer_name`), refuses self-signed
  certificates, sends SNI, disables compression and accepts TLS 1.2 and
  1.3. There is no option to turn the checks off; a private authority is
  trusted through `caFile`.
- Credentials are a password, sent with PLAIN or else LOGIN, or an OAuth
  2.0 access token, sent with XOAUTH2. The first mechanism the server offers
  is used; when it offers none of them, nothing is sent (MAIL_3926). When
  XOAUTH2 answers with an error challenge, the client sends an empty
  response, as the mechanism asks, and reads the final refusal. LOGIN sends
  the password only after the server accepts the username.
- The client says EHLO and never falls back to HELO. It sends MAIL FROM with
  SIZE when the server gives a limit, refuses a larger message before
  sending it, sends RCPT for each recipient, DATA, and the data with every
  line that starts with a dot doubled.
- A reply line must start with a code from 200 to 599; the lines of one
  reply share their code; a reply has at most 100 lines and a line at most
  2048 bytes. Every read and write waits at most `timeoutSeconds`, 30 by
  default and at most 600.
- Each `send()` opens a connection, sends one message, says QUIT and closes
  it; a failure of QUIT does not fail the send.

## Consequences

- A setting that asks for STARTTLS never sends a credential or a message in
  plain text, and a certificate that does not match the host ends the
  connection (MAIL_3941).
- A server with a private certificate needs its authority as `caFile`; a
  server without TLS needs `Encryption::None`, and receives credentials only
  on this machine.
- A broken or hostile server ends a send within the timeout and the reply
  limits.

## Alternatives Considered

- **Opportunistic STARTTLS.** Rejected: it is the behaviour stripping
  exploits.
- **An option to skip certificate checks.** Rejected: it is the most common
  way TLS clients lose their protection (ASVS 5.0 V12.3.2); `caFile` covers
  the legitimate case.
- **CRAM-MD5 and DIGEST-MD5.** Rejected: they rest on MD5, and over TLS PLAIN
  gives the server nothing more.
- **A pool of connections.** Rejected for 1.0 (ADR-005): a long-lived
  session adds state the transport would have to recover after each
  failure.

## References

- RFC 5321 §3, §4.1 and §4.2; RFC 6409; RFC 3207; RFC 8314; RFC 4954;
  RFC 4616; RFC 1870; RFC 7628 §3.2.3.
- Google, "The XOAUTH2 mechanism" (the empty response to an error
  challenge).
- CWE-295; CWE-319; ASVS 5.0 V12.1.1, V12.3.1, V12.3.2 and V12.3.4.
- SPEC-001 §5.
