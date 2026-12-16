# ADR-001 — An Immutable Message, Checked When Built

**Status:** Accepted
**Date:** 2026-12-16

## Context

A message is lines of text. A header ends at CRLF, so a subject, a display
name or a header value that carries a line break becomes a header of its
own: a `Bcc` added through a contact form, a second message smuggled into
the first (CWE-93; OWASP WSTG-INPV-10). Applications build messages from
what users type, and a check at the point of sending finds the problem far
from the code that let it in.

RFC 5322 allows more than any application needs: quoted local parts,
comments, address literals and, with SMTPUTF8, local parts outside ASCII.
Each form is one more place where two parsers can disagree about where an
address ends.

## Decision

- `Address`, `Header`, `Attachment` and `Email` are final readonly classes.
  Each checks its rules in its constructor or factory, and `Email` changes
  only through `with*()` methods that return a new message.
- `Address` accepts a dot-atom local part of ASCII characters, at most 64
  octets, and a domain of DNS labels (letters, digits, inner hyphens, 1–63
  octets each), 254 octets in all (RFC 5321 §4.5.3.1). A display name is
  UTF-8 without control characters, at most 256 bytes. Two addresses name
  one mailbox when their local parts match as written and their domains
  match without case.
- The subject is UTF-8 on one line. A body is UTF-8 and may hold line
  breaks of any kind; the writer turns them into CRLF.
- `Header` takes a name of 1–76 printable ASCII characters other than the
  colon and a value of at most 900 bytes of UTF-8 on one line. The fields
  that address or frame a message (`Bcc`, `Cc`, `Content-*`, `Date`,
  `From`, `Message-ID`, `MIME-Version`, `Reply-To`, `Return-Path`,
  `Sender`, `Subject`, `To`) belong to `Email` and the writer, and a header
  of that name is refused.
- `Attachment` holds content, never a path. A filename is 1–255 bytes of
  UTF-8 without control characters or path separators, and not `.` or
  `..`; a content type is a bare type/subtype; an inline part carries a
  Content-ID of the form `left@right` (RFC 2392), unique in the message.
- `Email::recipients()` returns To, Cc and Bcc with each mailbox once; the
  envelope sender is `From` unless `withEnvelopeSender()` sets another.

## Consequences

- No text that reaches a header can hold a line break, so header and
  command injection have no entry through this API.
- Some valid addresses are refused: quoted local parts, address literals
  and SMTPUTF8 local parts. A domain outside ASCII must be given in its
  A-label form (`xn--…`).
- A refusal happens where the value enters, with a code of the MAIL block,
  in the code that built the message.

## Alternatives Considered

- **The whole grammar of RFC 5322.** Rejected: rarely needed, and each form
  it adds is a form that relays and filters may read differently.
- **Removing line breaks instead of refusing them.** Rejected: a silent
  change hides the bug that let the line break in, and leaves a value the
  application did not write.
- **A mutable builder.** Rejected: a half-built message could be sent, and
  one shared between two senders could change under the first.

## References

- RFC 5322 §2.2, §3.4 and §3.6; RFC 5321 §4.1.2 and §4.5.3.1; RFC 2392.
- CWE-93; OWASP WSTG-INPV-10 (IMAP/SMTP injection); ASVS 5.0 V1.3.11.
- SPEC-001 §3.
