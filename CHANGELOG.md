# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Several `#[OA\Response]` of one status with different media types become one response.
  This changes the JSON of routes that have them: 3.x wrote the last one.

### Changed

- **Breaking:** a route whose handler cannot be read, such as a service id or a mistyped
  method, is refused with `UnreadableHandlerException` (OA_3830). 3.2.0 left it out and
  nothing said so. To leave such routes out, give `RouteDescriber` the closure
  `unreadable`, which receives each of them (ADR-008).
- **Breaking:** `#[OA\Undocumented]` holds for the classes that extend the one it is on,
  for an overridden method or a property declared again, and for those of an interface
  (ADR-003).
- **Breaking:** two `#[OA\Response]` of one status with one media type, without a body or
  with different descriptions are refused with `DuplicateResponseException` (OA_3829), and
  two `#[OA\Parameter]` with one name and place with `DuplicateParameterException`
  (OA_3824). Only the last one was written.
- **Breaking:** the maps by name are typed with the key `array-key`, because PHP holds a
  name made of digits as an integer.

### Fixed

- Names made of digits, such as a component `404` or a property `1`, ended in a
  `TypeError`, and a component beside another one lost its name. An object whose
  properties are named `0`, `1` and so on was written as a JSON list.
- `Document::withSchema()` and `withSecurityScheme()` return the same document when
  nothing is new, instead of checking all paths again: 300 routes that answer with the
  same 60 classes take 0.1 seconds instead of 2.7.

## [3.2.0] — 2026-12-28

### Security

- `RouteDescriber` leaves out a route whose handler names no loaded class or
  method: a mistyped one, a class name without `__invoke()`, an interface, a
  function name or a service id. It used to describe such a route from its path,
  so a mistyped handler published a route that `#[Undocumented]` was meant to hide.
  This is an exception to the [compatibility promise](README.md#compatibility), for
  security (ADR-008). `describe()` raises no error for it: after the update,
  compare the new `openapi.json` with the last one. A route that is missing needs
  its class and method as the handler, or its operation added with
  `Document::withOperation()`.
- A handler given as a closure made from a method, `$controller->show(...)`, is
  read with its class: the `#[Tag]`s and the `#[Undocumented]` of the class count.
  Only the attributes of the method did, so a route of an `#[Undocumented]`
  controller was described when its handler was given that way (ADR-003).

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  The other KaririCode packages of the application have to accept 3.0 too, as `kariricode/router` does from
  6.0.3 on; `composer update kariricode/openapi --with-all-dependencies` chooses such versions.
- For the development of this package only: `composer security` also runs the new `fail-closed` tests, where a
  handler that cannot be read and a document that does not resolve must end in a refusal, and the cognitive
  complexity of a method is at most 15 by the rule of DevKit (Specification 4.10.1, E-099).
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101).

## [3.1.5] — 2026-12-20

### Fixed

- Keep the generated duplicate-operation regression readable by the pinned
  Semgrep PHP parser, while retaining the attributed closure and assertions.

## [3.1.4] — 2026-12-20

### Added

- The OpenAPI recipe installs a PHPUnit contract test for stdout and file
  export in the generated application.

### Fixed

- Report invalid OpenAPI metadata on the console error stream instead of
  mixing diagnostics with document output. The recipe tests exercise invalid
  operation IDs and replacement of a document at the default destination.

- The generated OpenAPI export command exits with failure instead of
  reporting success when it cannot create the output directory or write the
  complete document.

## [3.1.3] — 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [3.1.2] — 2026-12-19

### Fixed

- Narrow the export recipe's console output option before using it, so the
  generated application passes Psalm at level 1 without a suppression.

## [3.1.1] — 2026-12-19

### Fixed

- The export command that `kcli add openapi` writes passes the style check
  of `kcode quality`: no blank line between its two properties.

## [3.1.0] — 2026-12-18

### Added

- A recipe for `kcli add openapi`: `src/Console/OpenApiExportCommand.php`
  and `config/packages/openapi.php`. In an application that `kcli new`
  created, `php bin/console openapi:export` writes `public/openapi.json`
  from `config/routes.php` (`--output=-` prints it). The command belongs to
  the application, which edits the title, version, servers and security
  schemes in its `document()`; the package keeps its runtime dependencies.

## [3.0.0] — 2026-12-18

Each failure is a final class of its own, built by one named constructor
per rule, and the package declares KaririCode Specification 4.8.1
(ADR-007). The README's "Upgrading from 2.x" maps every 2.x named
constructor to its 3.0 replacement.

### Changed

- **Breaking:** each `OaCode` case has its own final class on the
  Configuration base of kariricode/exception, whose private constructor
  fixes the code: 24 classes and 46 named constructors, none of which takes
  the text of its message (§8.4, E-073, E-074). `DocumentException` and
  `SchemaException` become the interfaces of their blocks, so a `catch` of
  them keeps working.
- **Breaking:** the rules that shared a text are named constructors of
  their own: a path that is no template and a template that names a
  parameter twice; a template name without a path parameter and a path
  parameter without a template name; an OAuth flow without its
  authorizationUrl and one without its tokenUrl; the nine rules of a schema
  keyword; the seven PHP types JSON cannot carry.
- What varies is typed data on the failure (`$object`, `$field`, `$path`,
  `$parameter`, `$keyword`, `$property`, `$name`, `$flow`, `$where`,
  `$jsonError`, …); a duplicate operation carries its `OperationMethod`
  and a duplicate parameter its `ParameterLocation`. A few messages name
  more than before: the property that `required` names, the key of an
  unknown OAuth flow.
- **Breaking:** requires kariricode/router ^6.0, whose routes
  `RouteDescriber` reads as before; the lock moves to kariricode/router
  6.0.0 and kariricode/exception 2.2.1.
- Declares KaririCode Specification 4.8.1; CI installs KaririCode Devkit
  1.9.0, pinned by its SHA-256.

### Added

- `tests/Conformance/ExceptionShapeTest.php` and `TestNamesTest.php`;
  `NamedConstructorsTest` checks the code, family, message and data of
  every named constructor.
- ADR-007; ADR-006 carries an amendment.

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

[Unreleased]: https://github.com/KaririCode-PHP/openapi/compare/v3.2.0...HEAD
[3.2.0]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.5...v3.2.0
[3.1.5]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.4...v3.1.5
[3.1.4]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.3...v3.1.4
[3.1.3]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.2...v3.1.3
[3.1.2]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.1...v3.1.2
[3.1.1]: https://github.com/KaririCode-PHP/openapi/compare/v3.1.0...v3.1.1
[3.1.0]: https://github.com/KaririCode-PHP/openapi/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/KaririCode-PHP/openapi/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/KaririCode-PHP/openapi/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/openapi/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/openapi/releases/tag/v1.0.0
