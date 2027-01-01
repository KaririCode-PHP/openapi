# ADR-001 — An Immutable Model of OpenAPI 3.1, Written as JSON

**Status:** Accepted
**Date:** 2026-12-16

## Context

An API description is read by people, by documentation tools and by code
generators, and each of them breaks in its own way on a document that
OpenAPI does not allow: a path parameter that is not required, two
operations with one operationId, a reference to a schema that does not
exist. Generators built on arrays find these mistakes late, in a tool that
cannot say which line of the application caused them. OpenAPI 3.1 aligned
its Schema Object with JSON Schema 2020-12, so the schema dialect is a
standard one, and the specification's own JSON Schema checks the shape of
a document.

The 2025 drafts of this package built documents as nested arrays and wrote
them with `json_encode`.

## Decision

- The model is a set of final readonly classes, one per OpenAPI object the
  package supports: `Document`, `Info`, `Contact`, `License`, `Server`,
  `Tag`, `PathItem`, `Operation`, `Parameter`, `RequestBody`, `MediaType`,
  `Response`, `Header`, `Components`, `SecurityScheme`, `OAuthFlow`,
  `SecurityRequirement` and `Schema`. Each checks, when it is built, the
  rules OpenAPI 3.1.2 states for it, and fails with a code of the OA block
  (ADR-006).
- `Document` adds paths, operations, components, servers, tags and security
  through `with*()` methods, each of which returns a new document and checks
  the rules that span the document: unique operationIds, no two paths that
  differ only in parameter names, path parameters that match the template.
- `Schema` holds the JSON Schema 2020-12 keywords an API description uses,
  built by named constructors and refined by `with*()` methods that check
  each keyword.
- `JsonWriter` writes the document as JSON, deterministically: fields in the
  order the specification lists them, schema keywords in one order,
  components sorted by name. It resolves what a growing document cannot:
  references and security requirements.
- The document declares OpenAPI 3.1.2, the latest 3.1 release, whose
  changes since 3.1.0 are editorial.

## Consequences

- A broken document fails where it is built, with a code and a message that
  names the field, the path or the component.
- A committed openapi.json changes only when the API does, so a review sees
  the change of the API, not of the generator.
- Each `with*()` checks the whole document again; building costs the square
  of the number of operations, which matters only for documents built on
  every request (README, Limits).
- Objects the package does not model (webhooks, callbacks, links, Example
  Objects, extensions) cannot be expressed until a minor release adds them.

## Alternatives Considered

- **Nested arrays.** Rejected: no rule is checked until a tool reads the
  output, and the shape of an array is not a type PHPStan and Psalm can
  check.
- **YAML output.** Rejected for 1.0: JSON needs no dependency, every OpenAPI
  tool reads it, and any YAML tool converts it.
- **OpenAPI 3.2.0.** Rejected for 1.0: tools read 3.1 more widely; 3.2 adds
  fields, so a later minor release can target it without breaking 3.1
  documents.

## References

- OpenAPI Specification 3.1.2, https://spec.openapis.org/oas/v3.1.2.html
- JSON Schema 2020-12, https://json-schema.org/draft/2020-12
- ADR-006 (exceptions and codes).

## Amendment — 4.0.0 (2027-01-01): names made of digits

PHP turns the array key `"404"` into an integer. The model reads such a name back as
text, and adds to a map without renumbering it: a component, a property, a scheme, a
scope or a header may be named so. The writer makes every map by name an object; with
the names 0, 1 and so on `json_encode()` wrote a list, which is no valid schema.
