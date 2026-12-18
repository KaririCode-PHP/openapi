# QD-V480-COMPLIANCE: kariricode/openapi

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `3990b1107355b6260182c204f8eaeca5d21a7172`
(2026-12-18), [run 50247774938](https://github.com/KaririCode-PHP/openapi/actions/runs/50247774938), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.0.0, released from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 111 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 248 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 65 file(s) in 61 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number, and the component is not on the request path: an application builds the document once, at deploy time or behind a cache, and serves the file (E-078, ADR-007) | not applicable |
| Unit tests | `composer test` | every suite passes; failOn* set | 298 tests, 1222 assertions | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 99%, mutation code coverage 100%, 5 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 6 examples: 5 passed, 0 failed, 1 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, the complexity baseline
(`tools/complexity-baseline.json`) is empty, and so is the `perf:audit` baseline.

The five escaped mutants change nothing a caller can observe: a cast of a
value that is already a string (`Document`), keys kept on an array whose values
alone are read (`Schema`), the order in which two keys that never appear
together are read (`Schema`, twice), and a second composition keyword the model
never builds (`JsonWriter`).

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/contract 2.14.1,
kariricode/exception 2.1.1 and kariricode/router 6.0.0; the suites pass on
them (298 tests, 1222 assertions, a local run on PHP 8.4.28). CI repeats
this on PHP 8.5.

## Output

The documents in `tests/Integration/Fixture/bookstore.json` and
`tests/Unit/Core/Writer/Fixture/every-object.json` validate against the OpenAPI 3.1
schema (openapi-spec-validator); the tests compare the writer's output with
them byte for byte.

## Reproduction

CI repeats every row above on each push to `main`
([run 50247774938](https://github.com/KaririCode-PHP/openapi/actions/runs/50247774938)).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
| Dependency review in CI needs the repository's dependency graph | author |
