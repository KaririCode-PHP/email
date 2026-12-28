# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/exception, contract, psr/clock
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, perf-audit, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, the fail-closed tests
kcode test --group=fail-closed   # hostile input and faults in a security path must end in a refusal
composer sbom        # CycloneDX 1.5 SBOM
kcode assure --profile=fast   # while working: style, analysis, complexity, loop audit
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs. Install once, on PHP 8.4, the release that `.github/workflows/ci.yml` pins by version and SHA-256. Mutation testing needs pcov or Xdebug. `kcode assure --plan` prints the controls `devkit.php` selects for `kcode assure`. The integration suite starts `tests/Support/smtp-server.php` in a child process and makes a self-signed certificate for each run, so it needs `proc_open`, `ext-openssl` and a loopback interface.

## Code rules (KaririCode Specification 4.11.0)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example, references and an `@see` link (§17), and one tier of §32.3; an `@api` signature exposes no `@internal` type. The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, inheritance other than an exception's family base, error suppression with `@`.
- **Immutability.** Every class is final and readonly, but `StreamConnection`, which holds a socket, `InMemoryTransport`, which keeps what it sends, and the exceptions.
- **Text that reaches the wire.** A value that ends up in a header or an SMTP command is checked on one line when it enters the model (ADR-001); the writer emits 7-bit text with CRLF only (ADR-002). A new field follows both rules.
- **TLS.** No option may turn off the verification of a certificate or a host name, or let a STARTTLS setting go on in plain text (ADR-003).
- **Exceptions.** Thrown only through named constructors, with a code of `MailCode`; a new code takes the next free number of its range (ADR-006). A message never carries an address, a header value, a secret or the text of a server's reply.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Tests.** Every bug fix ships with a test that fails without it. `tests/Unit/Core/Mime/Fixture/*.eml` hold the bytes the writer produces for fixed seeds; Git keeps their CRLF line ends (`.gitattributes`).

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`).
