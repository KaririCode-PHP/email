# ADR-002 — 7-Bit MIME Output

**Status:** Accepted
**Date:** 2026-12-16

## Context

Servers differ in what they accept beyond 7-bit text: 8BITMIME, BINARYMIME
and SMTPUTF8 are extensions a relay may not offer, and a line over 998
octets may be cut. In 2023 SEC Consult showed that servers read a bare LF
or CR inside the data differently, so a message could end early on one
server and carry a second message past it (SMTP smuggling). Tests need the
same bytes for the same message, while a real message needs a fresh
Message-ID and fresh boundaries.

## Decision

- The writer always produces 7-bit ASCII with CRLF line ends and no line
  over 998 octets, whatever the server offers.
- Text bodies are quoted-printable with `charset=utf-8`; a space or tab at
  the end of an encoded line is encoded (RFC 2045 §6.7 rule 3). Attachments
  are base64 in lines of 76 characters.
- Every line break of a body becomes CRLF before encoding, so the data holds
  no bare CR or LF.
- Header text outside ASCII becomes RFC 2047 encoded words of at most 42
  bytes of UTF-8, split between characters; filenames outside ASCII become
  RFC 2231 parameters. Header lines fold at spaces to keep to 78 characters,
  and a word longer than a line stays whole.
- One body is a single part; a text and an HTML body form
  `multipart/alternative`; inline parts wrap it in `multipart/related`
  (RFC 2387); files wrap the rest in `multipart/mixed`. Boundaries start
  with `=_`, which quoted-printable and base64 never produce.
- The Message-ID is 128 random bits at the sender's domain; the Date header
  comes from a PSR-20 clock. Both the clock and the randomizer are
  constructor arguments, so a test gets the same bytes every time.
- A size limit, 25 MiB by default and at least 1024 bytes, is checked on the
  content before encoding and on the message after it.

## Consequences

- Any relay carries the message as written, and no line end can surprise a
  server.
- Binary attachments grow by a third, and text outside ASCII by up to three
  times its size in quoted-printable.
- The whole message is built in memory; the size limit bounds that memory.

## Alternatives Considered

- **8bit or binary when the server offers it.** Rejected: smaller, but the
  writer would depend on the server, and a relay further on may not offer
  the extension.
- **SMTPUTF8.** Rejected for 1.0: it needs addresses outside ASCII through
  the whole path, which ADR-001 leaves out.
- **Streaming the message to the socket.** Rejected for 1.0: the size limit
  already bounds memory, and a stream would complicate the SIZE check and
  the retry of a failover.

## References

- RFC 5322 §2.1.1; RFC 2045 §6.7 and §6.8; RFC 2046 §5.1; RFC 2047; RFC
  2231; RFC 2387; RFC 2183.
- SEC Consult, "SMTP Smuggling – Spoofing E-Mails Worldwide" (2023);
  CVE-2023-51764, CVE-2023-51765, CVE-2023-51766.
- PSR-20 (clock). SPEC-001 §4.
