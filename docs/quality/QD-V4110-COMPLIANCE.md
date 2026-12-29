# QD-V4110-COMPLIANCE: kariricode/openapi

Quality record of version 3.2.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`91f5b754e`](https://github.com/KaririCode-PHP/openapi/commit/91f5b754e511b3157ba539c613ef2a3c81cb0e57),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 111 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 248 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 65 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and an application builds the document once, at deploy time or behind a cache, and serves the file (E-078, ADR-007) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 306 tests, 1,238 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 99.13% (909 of 917), domain 100.00% (543 of 543); branches: 93.18% (847 of 909), domain 92.15% (587 of 637); counted on a copy of `src/` in which the 14 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 1,254 mutants, 6 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 32 tests, 301 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 17 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 66 run, 1 illustrative | pass |

## Reproduction

[CI run 52422259809](https://github.com/KaririCode-PHP/openapi/actions/runs/52422259809) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`91f5b754e511b3157ba539c613ef2a3c81cb0e57`. The reviewer is an AI agent (Claude) that wrote
the correction for closures made from a method with its test, the row and the test for ASVS V1.2.3,
and the wording of the corrections it asked for, and none of the other changes. Another such agent had
reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review read the README, SECURITY.md, SPEC-001, CONTRIBUTING.md, the eight decision records and the 3.2.0 section of the changelog against the code, compared the counts and the table of errors with the classes, and ran the examples of the README. It had the README, the decision records and the changelog name the one exception to the compatibility promise: which routes leave the document, why the change does not wait for 4.0, that nothing reports it, and what to do. It also had five limits added to the README. At this commit the documents hold these texts. |
| G3: a manual review for P0 issues | Accepted, no P0 | No critical defect. Besides comments, two places of the code under src/ have changed since 3.1.5, both in HandlerAttributes, which reads the attributes of a handler: a route whose handler cannot be read is left out, and a closure made from a method is read with its class, which may hide the route or add tags. The changelog lists both under Security. They change no signature and raise no error, and the package names the routes that leave the document as its own exception to the compatibility promise. On this commit, 38 closures made from methods gave the same document as the pair of class and method. With the other handlers that can be read, 3.1.5 and this version gave the same bytes for 600 random routers. In 400 more, the router served each of the 2,600 described operations by the route it names. An independent JSON Schema validator accepted or refused 75,000 values exactly as the PHP types of 1,800 random classes say, with classes that name themselves, enums, unions and nullable values among them. No default value, constant, comment, private, protected or static property reached a document. A class of 10,000 properties is described within one second and a chain of 5,000 classes within three. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 1 agree in composer.json, README, SPEC-001 and SECURITY.md, and composer.json now declares the block of error codes. Both rows of the ASVS map were checked against the code: V1.2.3, of level 1, on escaping when JSON is built, which this review had added, and V13.4.5, of level 2, on documentation that is not exposed unless intended. The six tests they name exist and show what the rows say. |

The review ran on PHP 8.4.21 without the network: it checked the documents with a validator for JSON Schema 2020-12 and with rules written from the text of OpenAPI 3.1, not with the official schema of OpenAPI, and gave them to no documentation interface or client generator. The test suite passed; the review did not repeat mutation testing or the static analysis of the whole package. The reviewer wrote the correction that reads the class of a closure made from a method, and its test; the agent that prepares the release read and committed it. The reviewer also wrote the row and the test for ASVS V1.2.3 and the texts that this review corrected; five follow-up points are kept in a public issue.
