# ADR-005 — The Compatibility Promise

**Status:** Accepted
**Date:** 2026-12-16

## Context

KaririCode Specification 4.6.0 §32.3 says Semantic Versioning promises
nothing until a component says what its public API is: each public type
carries one tier (`@api`, `@experimental`, `@internal`), an `@api`
signature exposes only `@api` types, and the README's Compatibility section
states the promise and links to the decision record that set it, with what
the promise does not cover.

The package is read in two ways. Code calls its types and puts its
attributes on controllers and DTOs. Teams commit the document it writes and
review its changes, and client generators read it.

## Decision

- 37 types are `@api`: `Document`, the model, the enums, the eight
  attributes, `SchemaGenerator`, `GeneratedSchema`, `RouteDescriber`,
  `JsonWriter` and the exceptions with `OaCode`.
- Four types are `@internal`: `Model\Text` and `Model\JsonValue`, the rules
  the model shares; `Generator\Registrations`, the state of one generation;
  and `Integration\Router\HandlerAttributes`, the attributes read from one
  handler. No `@api` signature exposes them; the conformance suite checks
  it.
- Within 1.x a release does not remove or rename a type, a public method, a
  public property, a constant, an enum case or an attribute argument, and
  does not change a signature in a way that breaks a caller (§32.3).
- The promise also covers the codes of `OaCode`, the OpenAPI version a
  document declares within 3.1, and the documents a given input produces:
  the same routes, attributes and types give the same JSON, so a committed
  openapi.json changes only when the API does.
- It does not cover the wording of the messages, or performance.

## Consequences

- A fix that changes the JSON of a given input, such as a keyword written in
  another place, waits for a minor release and is listed in the changelog.
- A new attribute argument or a new `with*()` method can ship in a minor
  release; removing one waits for 2.0.0.

## Alternatives Considered

- **`@api` for `HandlerAttributes`.** Rejected: its shape follows the
  attributes, and freezing it would freeze the order in which they are read.
- **Leave the output out of the promise.** Rejected: the document is what
  teams commit and what clients are generated from; a change of its bytes
  without a change of the API is noise in every review.

## References

- KaririCode Specification 4.6.0 §32.3 and §17.2.
- kariricode/parser ADR-019 (the model of the three tiers).
- ADR-001 (determinism of the writer).

## Amendment — 3.0.0 (2026-12-18)

The promise holds within each major release: what this record says of 1.x
holds of 2.x and of 3.x. 3.0.0 breaks it once, as a major may: each failure
becomes a final class of its own (ADR-007), and the package requires
kariricode/router 6.0. The codes, the API of the model and the JSON a given
input produces do not change.

## Amendment — 3.2.0 (2026-12-28)

3.2.0 makes one exception to the promise, for security: a route whose handler
cannot be read, which 3.1.5 described, leaves the document (ADR-008).

## Amendment — 4.0.0 (2027-01-01)

4.0.0 breaks the promise, as a major may: an unreadable handler is refused (ADR-008),
`#[Undocumented]` is inherited, and attributes that are given twice are joined or refused
(ADR-003). 63 types are `@api`. `Core\Generator\Hidden`, which reads that attribute, is a
fifth `@internal` type.
