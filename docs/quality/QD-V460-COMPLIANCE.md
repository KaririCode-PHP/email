# QD-V460-COMPLIANCE: kariricode/email

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
measured runs on 2026-12-16 of `main` at `016eaf8aad76edd74aaba7e91744973d38b562f2`:
every command below ran on PHP 8.4.28 with KaririCode Devkit 1.8.0
(`kcode.phar`, SHA-256
`ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`), the tools
locked in `devkit.lock` and the runtime locked in `composer.lock`
(kariricode/exception 2.1.2, kariricode/contract 2.16.0, psr/clock 1.0.0),
and the CI run of that revision,
[run 49850564194](https://github.com/KaririCode-PHP/email/actions/runs/49850564194),
passed the same gates on PHP 8.4 and the suites on PHP 8.5 with the lowest
dependencies. The component version is the first release (1.0.0).

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 70 files that can be fixed | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors; types inferred for 100% of the code | pass |
| Complexity | `composer complexity` | §13 budgets | 170 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 38 file(s), 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number | not applicable |
| Tests | `composer test` | every suite passes; failOn* set | 448 tests, 1572 assertions (unit, integration, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | 981 mutants, 977 killed, 4 escaped; MSI 99%, mutation code coverage 100% | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory in the runtime or the toolchain; secret-scan: 0 finding(s); self-test ok | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 7 examples: 4 passed, 0 failed, 3 illustrative not run | pass |

PHPStan and Psalm run without a baseline, the complexity baseline
(`tools/complexity-baseline.json`) is empty, and so is the `perf:audit`
baseline. The complexity check also prints two warnings of its soft budget
of ten public methods per class: `Email` has 13, its `with*()` methods and
the two envelope readers, and `InvalidMessageException` 14, one named
constructor per code; splitting either would scatter one concept over
several types.

The four escaped mutants change nothing a caller can observe: each removes
a cast of a value that is already of the cast type, `strrpos()` on an
address that always holds "@" (`Address`, twice), and `preg_replace()` and
`preg_replace_callback()` with fixed patterns on valid UTF-8, which return
null only on an error that cannot occur there (`HeaderEncoder`,
`SmtpSession`).

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/contract 2.14.1,
kariricode/exception 2.1.2 and psr/clock 1.0.0; the suites pass on them
(448 tests). CI repeats this on PHP 8.5.

## Output

`tests/Unit/Mime/Fixture/*.eml` hold the bytes the writer produces for
fixed seeds, and the unit tests compare them byte for byte. The integration
suite sends through a PHP SMTP server in a child process, over plain TCP,
STARTTLS and implicit TLS with a certificate made for each run, and compares
the data the server receives with the writer's output; it also checks that
an untrusted certificate, a certificate for another name, a closed port, a
silent server, a server that hangs up and an over-long reply line each end
in their own code.

## Reproduction

CI repeats every row above on each push to `main` and on pull requests
([run 49850564194](https://github.com/KaririCode-PHP/email/actions/runs/49850564194)).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.
- Interoperability with real providers (Gmail, Microsoft 365, Amazon SES
  SMTP): the dialog is tested against the RFCs and a local server, not
  against their servers.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
