# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.0.0] — 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 1.x | 2.0 |
  |---|---|
  | `KaririCode\OpenApi\Generator\` | `KaririCode\OpenApi\Core\Generator\` |
  | `KaririCode\OpenApi\Model\` | `KaririCode\OpenApi\Core\Model\` |
  | `KaririCode\OpenApi\Writer\` | `KaririCode\OpenApi\Core\Writer\` |

- The tests mirror the new folders.
- Requires kariricode/router ^5.0, which moved its folders the same way.
- The lock moves to kariricode/contract 2.16.1, kariricode/exception
  2.1.12 and kariricode/router 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [1.0.1] — 2026-12-16

### Fixed

- Every method call, static call and `new` with three or more arguments
  names them, as Specification 4.6.0 §30 asks: 85 calls in the document, the
  schema generator and its registrations, the route describer, the model
  objects and the document exception. No behaviour changes.
- `SpecConformanceTest` checks the rule over `src/`, with the PHP parser
  the toolchain installs.

## [1.0.0] — 2026-12-16

First release. The 2025 drafts of an OpenAPI generator for KaririCode were
rewritten for KaririCode Specification 4.6.0 and OpenAPI 3.1.2.

### Added

- `Document` and the model of OpenAPI 3.1.2: `Info`, `Contact`, `License`,
  `Server`, `Tag`, `PathItem`, `Operation`, `Parameter`, `RequestBody`,
  `MediaType`, `Response`, `Header`, `Components`, `SecurityScheme`,
  `OAuthFlow` and `SecurityRequirement`, final readonly objects that check
  the rules of the specification when they are built (ADR-001).
- `Schema`, a JSON Schema 2020-12 schema built by named constructors and
  refined by `with*()` methods that check each keyword.
- `SchemaGenerator` and `GeneratedSchema`: schemas and components from PHP
  classes, backed enums and built-in types, refined by `#[Property]` and
  `#[Component]` (ADR-002).
- `RouteDescriber`: paths, path parameters and operations from the routes of
  kariricode/router 4.2, completed by `#[Operation]`, `#[Parameter]`,
  `#[RequestBody]`, `#[Response]`, `#[Tag]` and `#[Undocumented]` on the
  handlers (ADR-003).
- `JsonWriter`: deterministic JSON, with references and security
  requirements resolved before it writes.
- `OaCode`, `OpenApiException`, `DocumentException` and `SchemaException`:
  block 3800–3899 under the prefix OA, on the Configuration family of
  kariricode/exception (ADR-006).
- ADR-001 to ADR-006, SPEC-001, the documentation index, the quality record
  QD-V460-COMPLIANCE, SECURITY.md with the threat model and the ASVS map.

[Unreleased]: https://github.com/KaririCode-PHP/openapi/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/KaririCode-PHP/openapi/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/openapi/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/openapi/releases/tag/v1.0.0
