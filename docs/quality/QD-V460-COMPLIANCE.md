# QD-V460-COMPLIANCE: kariricode/openapi

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
measured runs on 2026-12-16 of `main` at `6473f604d66eeb1203924634e025a1ec22c5bc00`:
every command below ran on PHP 8.4.28 with KaririCode Devkit 1.8.0
(`kcode.phar`, SHA-256
`ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`), the tools
locked in `devkit.lock` and the runtime locked in `composer.lock`
(kariricode/exception 2.1.1, kariricode/router 4.2.0, kariricode/contract
2.16.0), and the CI run of that revision,
[run 49828898645](https://github.com/KaririCode-PHP/openapi/actions/runs/49828898645),
passed the same gates on PHP 8.4 and the suites on PHP 8.5 with the lowest
dependencies. The component version is the first release (1.0.0).

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 83 files that can be fixed | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors; types inferred for 100% of the code | pass |
| Complexity | `composer complexity` | §13 budgets | 204 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 41 file(s), 0 finding(s), 0 accepted by the baseline | pass |
| Unit tests | `composer test` | every suite passes; failOn* set | 267 tests, 934 assertions (unit, integration, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | 982 mutants, 977 killed, 5 escaped; MSI 99%, mutation code coverage 100% | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory in the runtime or the toolchain; secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 6 examples: 5 passed, 0 failed, 1 illustrative not run | pass |

PHPStan and Psalm run without a baseline, the complexity baseline
(`tools/complexity-baseline.json`) is empty, and so is the `perf:audit` baseline.

The five escaped mutants change nothing a caller can observe: a cast of a
value that is already a string (`Document`), keys kept on an array whose values
alone are read (`Schema`), the order in which two keys that never appear
together are read (`Schema`, twice), and a second composition keyword the model
never builds (`JsonWriter`).

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/contract 2.14.1,
kariricode/exception 2.1.1 and kariricode/router 4.2.0; the suites pass on
them (267 tests). CI repeats this on PHP 8.5.

## Output

The documents in `tests/Integration/Fixture/bookstore.json` and
`tests/Unit/Writer/Fixture/every-object.json` validate against the OpenAPI 3.1
schema (openapi-spec-validator); the tests compare the writer's output with
them byte for byte.

## Reproduction

CI repeats every row above on each push to `main`
([run 49828898645](https://github.com/KaririCode-PHP/openapi/actions/runs/49828898645)).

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
