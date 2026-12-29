# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/exception, contract, router
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, perf-audit, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, fail-closed tests
composer sbom        # CycloneDX 1.5 SBOM
kcode assure --profile=fast   # while working: style, analysis, complexity, loop audit
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs (ADR-004). Install the release that `.github/workflows/ci.yml` pins by version and SHA-256. Mutation testing needs pcov or Xdebug. `kcode assure --plan` prints the controls `devkit.php` selects for `kcode assure`.

## Code rules (KaririCode Specification 4.11.0)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example, references and an `@see` link (§17), and one tier of §32.3; an `@api` signature exposes no `@internal` type. The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, inheritance other than an exception's family base, error suppression with `@`.
- **Immutability.** Every class is final and readonly, but `Core\Generator\Registrations`, the state of one `generate()` call (ADR-002), and the exceptions.
- **The router.** Only `Integration\Router` imports kariricode/router; the model, the generator and the writer know no router (ADR-003). The conformance suite checks it.
- **Exceptions.** Each failure is a final class of its own, thrown only through its named constructors, with a code of `OaCode`; a new code takes the next free number of its range in CODE-BLOCKS.md (ADR-006, ADR-007).
- **Output.** The JSON a given input produces is part of the compatibility promise: a change to it ships in a minor release and is listed in the changelog (ADR-005). `tests/Integration/Fixture/bookstore.json` and `tests/Unit/Core/Writer/Fixture/every-object.json` hold the expected documents; both validate against the OpenAPI 3.1 schema.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Tests.** Every bug fix ships with a test that fails without it.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`).
