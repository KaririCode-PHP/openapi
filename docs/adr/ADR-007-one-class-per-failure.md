# ADR-007 — One Final Class per Failure

**Status:** Accepted
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §8.4 (errata E-073 to E-076) settles the
shape of a failure: each failure a component raises is a `final` class on
the base of its family; its private constructor fixes the code; each public
static named constructor states one rule and takes no text from its caller;
what a handler needs is typed data. The family follows who can fix the
failure (E-075, E-076).

OpenAPI 2.0.0 kept two classes for 24 codes (ADR-006). Three named
constructors took their rule as text: `invalidSecurityScheme($rule)`,
`invalidSchema($keyword, $rule)` and `unsupportedType($type, $reason)`, so a
rule had as many wordings as call sites, and a caller could not tell two
failures of one code apart without reading the message. Some codes joined
two rules in one text: a path that is no template and a template that names
a parameter twice; a template name without a path parameter and a path
parameter without a template name; an OAuth flow that lacks one URL or
both. ADR-006 rejected one class per failure as 25 classes for one family;
§8.4 now asks for it.

## Decision

- **One final class per code.** Each `OaCode` case has its own final class
  on the Configuration base of kariricode/exception, whose private
  constructor fixes the code, built only by its named constructors: 24
  classes and 46 named constructors (the README lists them).
  `DocumentException` and `SchemaException` become the interfaces of their
  blocks, so a `catch` of them keeps working, and every exception keeps
  implementing `OpenApiException`.
- **No text from callers.** Each rule is a named constructor:
  `InvalidSecuritySchemeException::apiKeyInPath()`,
  `InvalidSchemaException::negative($keyword)`,
  `UnsupportedTypeException::forPureEnum($where)`. The rules that were
  joined are two: `InvalidPathException::notATemplate()` and
  `parameterNamedTwice()`, `PathParameterMismatchException::undeclared()`
  and `notInTemplate()`, `flowWithoutAuthorizationUrl()` and
  `flowWithoutTokenUrl()`. A method and a location of a parameter are the
  enums `OperationMethod` and `ParameterLocation`.
- **The family stays Configuration.** A description is written by the
  application's developers and fails while it is built or written, before
  any request reads it (ADR-006).
- **Messages state the rule.** What varies is typed data on the failure:
  the object and field of an empty text, the path, the parameter, the
  keyword, the property, the name, the flow, the JSON error of a document
  json_encode() refuses. Names chosen by the application's developers, such
  as a path or a component name, stay in the message, quoted; nothing a
  request carried ever does (E-047).

## Consequences

- One rule has one wording, written once in its class; a build script reads
  the class and its typed data, or catches `OpenApiException` as before.
- A major release: the named constructors change, and a few messages name
  more than before. The README's "Upgrading from 2.x" maps them.
- The package is not on the request path: an application builds the
  document once, at deploy time or behind a cache, and serves the file, so
  it declares no instruction lane (E-078).

## Alternatives Considered

- **Keep the two classes with many codes.** Rejected: §8.4 gives each code
  its class.
- **Keep the rule as an argument, from a closed list.** Rejected: §8.4 asks
  for no text from callers, and a list of rule texts is a named constructor
  per rule in another form.

## References

- KaririCode Specification 4.8.1 §8.4; errata E-047, E-073 to E-076, E-078.
- kariricode/exception CODE-BLOCKS.md:
  https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- ADR-006.
