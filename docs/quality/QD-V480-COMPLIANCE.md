# QD-V480-COMPLIANCE: kariricode/email

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `0c25892b0aff1508e741224da17607a11ca6d6d1`
(2026-12-18), [run 50216971117](https://github.com/KaririCode-PHP/email/actions/runs/50216971117), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.0.0, released from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 107 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 201 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 71 file(s) in 45 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number | not applicable |
| Tests | `composer test` | every suite passes; failOn* set | 463 tests, 1820 assertions (unit, integration, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 99%, mutation code coverage 100%, 4 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 7 examples: 4 passed, 0 failed, 3 illustrative not run. | pass |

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
(463 tests). CI repeats this on PHP 8.5.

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
([run 50216971117](https://github.com/KaririCode-PHP/email/actions/runs/50216971117)).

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

## Dependency verification on 2026-12-28

PHP 8.4.28 and DevKit 1.14.2. The project lock retains Exception 2.x.
The locked suite passed 463 tests.
An isolated Composer resolution with Exception 3.0.0 and Contract 2.17.3 passed the same 463 tests.

Reproduce in a disposable checkout with `composer update kariricode/exception:3.0.0 kariricode/contract:2.17.3 -W` followed by `kcode test`.

This check does not establish release admission or change the declared conformance level.
