# ADR-006 — Exceptions and the OA Code Block

**Status:** Accepted
**Date:** 2026-12-16

## Context

KaririCode Specification 4.6 §8.4 identifies a failure by its
kariricode/contract exception family plus a code that belongs to one
component. kariricode/exception keeps the registry of code blocks,
CODE-BLOCKS.md, and the family bases with the code carried in the message,
`[OA_3821] ...`. A document is written by the application's developers and
fails while it is built, before any request reads it.

## Decision

- The package holds block 3800–3899 under the prefix OA, claimed in
  kariricode/exception 2.1.1: 3800–3819 an object of the model, 3820–3839
  the document as a whole, 3840–3859 a schema from a PHP type, 3860–3899
  unused.
- `OaCode` is the code table; a code is stable API.
- Two exceptions, both on the Configuration family base of
  kariricode/exception: `DocumentException` for the model and the document,
  `SchemaException` for PHP types. Both are final, built only by named
  constructors, and implement the marker `OpenApiException`, which exposes
  `$errorCode`.
- Messages name the field, the path, the component or the PHP type at
  fault, quoted by kariricode/exception, never a value a request carried
  (Specification E-047).
- The conformance suite reads CODE-BLOCKS.md from the installed
  kariricode/exception and checks the block, the prefix and the layout.

## Consequences

- A build script catches `OpenApiException` and reads one code per failure;
  an edge that classifies failures sees a Configuration failure, a fault of
  the server, and answers with a generic text.
- kariricode/exception ^2.1.1 is the floor: earlier releases lack the OA row
  that the conformance suite reads.

## Alternatives Considered

- **The Validation family.** Rejected: validation failures are a caller's
  input; a broken document is the server's own configuration.
- **One exception per failure.** Rejected: 25 classes for one family; the
  code already tells the failures apart.

## References

- KaririCode Specification 4.6 §8.4 and E-047.
- kariricode/exception CODE-BLOCKS.md and ADR-002 (the registry).
- kariricode/graphql SchemaException (the same family for a schema that
  fails while it is built).

## Amendment — 3.0.0 (2026-12-18)

ADR-007 gives each code its own final class: the two exceptions of this
record become 24 final classes on the same Configuration base, and
`DocumentException` and `SchemaException` the interfaces of their blocks,
so a `catch` of them keeps working. One exception per failure, rejected
above, is what KaririCode Specification 4.8.1 §8.4 asks for. The block, its
layout and the family stay as this record decided.
