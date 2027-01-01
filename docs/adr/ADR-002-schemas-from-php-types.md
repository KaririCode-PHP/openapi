# ADR-002 — Schemas from PHP Types

**Status:** Accepted
**Date:** 2026-12-16

## Context

The bodies an API sends and receives are, in a KaririCode application,
classes: readonly DTOs with typed properties, backed enums, dates. A
schema written by hand next to each class drifts from it. PHP's types say
most of what a schema needs; what they cannot say, a description, a
format, bounds, the items of an array, an attribute can.

## Decision

- `SchemaGenerator::generate()` reads a class, an enum or a built-in type
  name and returns a `GeneratedSchema`: the schema to use, a reference for
  a class or an enum, and the components it needs, with the PHP type each
  came from.
- A class becomes an object component with one property per public,
  non-static property, in declaration order. A property is required when it
  has no default value, its own or its promoted constructor parameter's: a
  value the class cannot be built without is one that JSON must carry.
- Built-in types map to JSON Schema types; a nullable type adds `"null"` to
  the type, or becomes `anyOf [schema, null]` for a reference; a union
  becomes `anyOf`; `DateTimeInterface` becomes a `date-time` string; a
  backed enum becomes an enum component of its values.
- A component is named after the class's short name, or after
  `#[Component(name:)]`. A name is claimed before its schema is built, so a
  class that refers to itself gets a reference. One name holds one PHP type
  in a run, and across the routes of a `RouteDescriber` run (OA_3842).
- `#[Property]` adds the JSON name, a description, a format, examples,
  bounds, a pattern and the items of an array; `#[Undocumented]` leaves a
  property out.
- Types JSON cannot carry fail with OA_3841: closures, generators,
  callable, iterable, object, a pure enum, an intersection, an interface.

## Consequences

- The schema of a class follows the class: a new property appears in the
  next document.
- Docblock types such as `@var list<Book>` are not read; the attribute says
  what the docblock says, and is checked by PHP. An associative array, a
  JSON object, needs a schema written by hand (README, Limits).
- A serializer that renames properties needs `#[Property(name:)]` on each;
  no naming strategy is applied.

## Alternatives Considered

- **Parse docblocks.** Rejected: resolving the names a docblock uses needs
  the imports of its file, and a wrong guess yields a schema that looks
  right and is not.
- **Required means not nullable.** Rejected: a nullable property without a
  default must still be sent, as null; only a default lets JSON leave it out.
- **Component names with their namespace.** Rejected: names such as
  `App_Http_Dto_Book` leak the code's layout into the API; a collision is
  rare, and #[Component] resolves it.

## References

- JSON Schema 2020-12 validation, §6 and §7.
- OpenAPI Specification 3.1.2, Schema Object and Components Object.
- ADR-001 (the model), ADR-003 (the describer reads the generator's
  components).

## Amendment — 4.0.0 (2027-01-01): a hidden property stays hidden

A property that `#[Undocumented]` leaves out stays out where a class that extends the one
it is on, or implements the interface it is on, declares it again. PHP does not inherit
the attribute, so such a class published it.
