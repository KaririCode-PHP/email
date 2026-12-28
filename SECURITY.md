# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| < 3.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/email/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The package runs inside the application, takes values that often come from
users (names, subjects, addresses), and talks to a server over the network.
It defends these things:

| Threat | Defence |
|---|---|
| A line break in a subject, a display name, an address or a header value adds a header or an SMTP command: a hidden `Bcc`, a second message (CWE-93) | every text that reaches a header or a command is checked on one line when the message is built (MAIL_3900–3905); the fields that address a message cannot be set as headers (MAIL_3904) |
| A bare CR or LF in a body ends the data early on one server and smuggles a second message past it (SMTP smuggling, CVE-2023-51764 and others) | every line break of a body becomes CRLF before encoding, the message is 7-bit with CRLF only, and lines that start with a dot are doubled |
| Someone on the path reads or changes the traffic, or poses as the server (CWE-295, CWE-319) | every TLS connection verifies the chain and the host name, with no option to turn it off; TLS 1.2 or 1.3; a private authority goes in `caFile` |
| STARTTLS is stripped from the EHLO reply so the client goes on in plain text | `Encryption::StartTls` requires STARTTLS and stops before any credential when it is missing (MAIL_3942); the capabilities read before TLS are dropped |
| Plain text sent ahead of the TLS handshake is taken for a reply that came over TLS (CWE-349) | a server that sends anything between its reply to STARTTLS and the handshake is left before the handshake (MAIL_3941) |
| Credentials leave in plain text, or end up in a log or a dump (CWE-522, CWE-532) | credentials go only over TLS or to this machine (MAIL_3924); the secret is a `SensitiveParameterValue`, hidden from `var_dump()`, `print_r()`, `var_export()` and stack traces, and the credentials refuse serialization; messages never carry a secret |
| A Bcc recipient is disclosed to the others (CWE-200) | Bcc addresses go only to the server, as RCPT, never into the message |
| A hostile or broken server holds the client: an endless reply, a line without an end, silence (CWE-400) | at most 100 lines per reply and 2048 bytes per line (MAIL_3931); every read and write has a timeout (MAIL_3955) |
| A message too large for memory or for the server | a size limit, 25 MiB by default, checked before and after encoding, and the server's SIZE checked before sending (MAIL_3913) |
| A message sent twice after a failure that hid whether it arrived | when no reply accepts or refuses the message after its data, the send ends in `DeliveryUncertainException` (MAIL_3970), and a failover never moves on after it |
| An attachment that reads a file the user named (CWE-22) | attachments are content; the package never opens a file |
| Addresses and personal data in logs | messages name the part or the command, never an address, a header value or the text of the server's reply (Specification E-047) |

Out of scope, by design:

- Abuse of the application as a relay: how many messages a user may make
  it send, and to whom, is the application's (ASVS 5.0 V2.4.1); a rate
  limiter belongs around `Transport`.
- The content of HTML bodies. Mail clients render them; an application that
  puts user input in a body encodes it for HTML first.
- SPF, DKIM and DMARC. They are properties of the sending domain and its
  relay; the package does not sign.
- Where secrets come from. The application reads the password or the token
  from its secret store and passes it in.

## ASVS 5.0 requirement map

The package declares level 1; rows above it are listed because the package
exists for them. ASVS verifies applications, so each row names what the package
does and what stays with the application. The requirement text is
summarized here; the authoritative wording is in
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0), chapters V1
and V12.

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.3.11 user input is sanitized before it reaches mail systems, against SMTP and IMAP injection | 2 | refuses line breaks and control characters in every text of a header or a command, and the headers that address a message | build messages through `Email`, never by concatenating raw header text | `EmailTest::aSubjectOnMoreThanOneLineIsRefused`, `HeaderTest::aValueThatCouldStartAnotherHeaderIsRefused`, `AddressTest`, `MimeWriterTest::theHeaderNeverShowsBcc` |
| V12.1.1 only TLS 1.2 and 1.3 are enabled | 1 | asks for TLS 1.2 or 1.3 on every connection | keep OpenSSL current | `StreamConnectorTest::startTlsUpgradesBeforeTheCredentials`, `StreamConnectorTest::implicitTlsEncryptsFromTheFirstByte`, `StreamConnectorTest::anUnsafeStartTlsUpgradeEndsBeforeTheCredentials` |
| V12.3.1 outbound connections use TLS with no fallback to plain text | 2 | `StartTls` and `Implicit` never fall back; `None` must be chosen, and carries credentials only to this machine | choose `submission()` or `implicitTls()` for any remote server | `SmtpSessionTest::aServerThatDoesNotOfferStartTlsIsLeftBeforeTheCredentials`, `SmtpSettingsTest::credentialsGoInTheClearOnlyToThisMachine` |
| V12.3.2 TLS clients validate the server's certificate | 2 | verifies the chain and the host name on every connection, with no switch to turn it off | — | `StreamConnectorTest::aCertificateThatDoesNotCheckOutEndsTheConnection` |
| V12.3.4 a private certificate is trusted only through its own authority | 2 | trusts a private authority only through `caFile` | pass the authority of the internal relay, not a bundle that trusts everything | `StreamConnectorTest::startTlsUpgradesBeforeTheCredentials` |

## Supply chain

- Runtime dependencies: `kariricode/exception`, the family bases and the
  code table, which builds on `kariricode/contract` alone; `psr/clock`, an
  interface; and `ext-openssl`.
- `composer.lock` is committed. `composer security` validates the manifest,
  audits the runtime lock and the toolchain lock (`.kcode/composer.lock`)
  for advisories, scans the tree for secrets and runs the fail-closed tests:
  hostile input or a fault in a security path must end in a refusal.
- `composer sbom` writes a CycloneDX document; CI keeps it as a build
  artifact.
- CI installs kcode with a verified checksum, pins every action by its full
  commit SHA and runs the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.11.0
  §32.2).
