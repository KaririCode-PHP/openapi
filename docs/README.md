# KaririCode\OpenApi — Documentation

Where each decision about `kariricode/openapi` 3.x is written down, and how to verify it. The package follows KaririCode Specification 4.11.0 and ARFA 1.3 level 1, writes OpenAPI 3.1.2, and reads the routes of `kariricode/router` ^6.0.

## Architecture

```text
   kariricode/router ── Router::routes() ──┐
                                            ▼
   ┌──────────────────────────────────────────────────────────────┐
   │ Integration\Router\RouteDescriber                            │
   │   per route: methods (no implicit HEAD, OpenAPI methods only)│  ADR-003
   │              variants of the pattern, shortest first         │
   │              path parameters from {name:type}                │
   │   per handler: HandlerAttributes ── #[Operation] #[Parameter]│
   │                #[RequestBody] #[Response] #[Tag] #[Undoc...] │
   └───────────────┬───────────────────────────┬──────────────────┘
                   │ types named by attributes │ operations
   ┌───────────────▼──────────────┐   ┌────────▼─────────────────────┐
   │ Generator\SchemaGenerator     │   │ Document                     │  ADR-001
   │  class → object component     │──▶│  paths · components ·        │
   │  backed enum → enum component │   │  servers · security · tags   │
   │  ?T, A|B, DateTimeInterface   │   │  with*() checks every rule   │
   │  #[Property] #[Component]     │   └────────┬─────────────────────┘
   └──────────────────────────────┘            │
                     ADR-002          ┌────────▼─────────────────────┐
                                      │ Writer\JsonWriter             │
                                      │  $ref and security resolved   │  OA_3826, OA_3827
                                      │  spec field order, sorted     │
                                      │  components → same bytes      │
                                      └──────────────────────────────┘
   errors → one final class per code, Configuration family, [OA_38xx]   (ADR-006, ADR-007)
```

## Documents

| Document | Question it answers |
|---|---|
| [ADR-001](adr/ADR-001-an-immutable-model-written-as-json.md) | Why the description is a model of final readonly objects that check OpenAPI's rules, written as JSON |
| [ADR-002](adr/ADR-002-schemas-from-php-types.md) | How PHP types become JSON Schema, and when a property is required |
| [ADR-003](adr/ADR-003-paths-from-the-router.md) | How the routes of kariricode/router become paths, parameters and operations |
| [ADR-004](adr/ADR-004-toolchain-through-kcode.md) | Why the tools come from KaririCode Devkit and run the committed configs |
| [ADR-005](adr/ADR-005-the-compatibility-promise.md) | What a release within a major may not change, the JSON a given input produces included |
| [ADR-006](adr/ADR-006-exceptions-and-the-oa-code-block.md) | Which family the exceptions belong to, and why the codes live in `OaCode` |
| [ADR-007](adr/ADR-007-one-class-per-failure.md) | Why each code has its own final class, built by one named constructor per rule |
| [ADR-008](adr/ADR-008-an-unreadable-handler-is-left-out.md) | Why a route whose handler cannot be read stays out of the document |
| [SPEC-001](spec/SPEC-001-openapi.md) | Normative behaviour: the types, the rules each object checks, the mappings, the output |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 3.2.0 against Specification 4.11.0 |
| [QD-V480](quality/QD-V480-COMPLIANCE.md) | Specification 4.8.1 gate evidence, with its status |
| [QD-V460](quality/QD-V460-COMPLIANCE.md) | Specification 4.6.0 gate evidence, with its status |
| [SECURITY](../SECURITY.md) | How to report a vulnerability; the threat model and the ASVS map |

## ARFA 1.3 — declared level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable State | met | every class of the model, the generator, the describer and the writer is `final readonly`; `Registrations` is the state of one `generate()` call and leaves it only as a `GeneratedSchema` |
| P2 Reactive Flow | level 2 | not in this package: a document is built once, not per request |
| P3 Adaptive Context | level 2 | not in this package |
| P4 Protocol Agnosticism | met | the model and the writer know no protocol; kariricode/router is read only under `src/Integration/Router` (SpecConformanceTest) |
| P5 Continuous Observability | not applicable | recommended at level 1; a build step, not a running service, has nothing to export: every failure carries a code and names what failed |

## Layout

```text
kariricode-openapi/
├── src/
│   ├── Document.php
│   ├── Attribute/        the eight attributes a handler or a class carries
│   ├── Enum/             OperationMethod, ParameterLocation, ScalarType
│   ├── Exception/        OaCode, OpenApiException, the interfaces DocumentException and SchemaException, one final class per code
│   ├── Core/
│   │   ├── Generator/    SchemaGenerator, GeneratedSchema, Registrations
│   │   ├── Model/        the OpenAPI objects and Schema
│   │   └── Writer/       JsonWriter
│   └── Integration/Router/  RouteDescriber, HandlerAttributes
├── tests/
│   ├── Unit/             one test class per part
│   ├── Integration/      a bookstore's routes, described and compared with a validated document
│   ├── Conformance/      Specification 4.11.0 rules over src/, the exception shape, test names, the code block registry
│   └── Support/Fixture/  DTOs, enums and controllers the tests read
└── docs/                 ADRs, SPEC-001, the quality record
```
