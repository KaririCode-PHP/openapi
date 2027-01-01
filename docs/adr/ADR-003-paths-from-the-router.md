# ADR-003 — Paths from kariricode/router

**Status:** Accepted
**Date:** 2026-12-16

## Context

A KaririCode application declares its routes once, on a kariricode/router
registry: methods, a pattern with typed placeholders and optional parts, a
handler and a name. A description written apart from those routes drifts
from them. OpenAPI paths are templates with `{name}` parameters and no
optional parts; OpenAPI 3.1 describes eight HTTP methods; and the router
also serves protocols that are not HTTP methods, such as gRPC calls.

## Decision

- `RouteDescriber::describe()` adds to a `Document` one operation per route
  and documented method, in the router's order, and the components the
  handler's attributes need.
- A pattern becomes one path template per variant of its optional parts,
  shortest first: `/archive[/{year:int}]` gives `/archive` and
  `/archive/{year}`.
- Each path parameter gets a schema from its type: `int` an integer with
  minimum 0, `slug` a string with the slug pattern, `uuid` a string of format
  uuid, `string` and `any` a string, a `regex(...)` constraint a string with
  that pattern, anchored.
- The HEAD that the router adds to a GET route is left out; a method
  OpenAPI 3.1 cannot describe is left out; a route left with no method is
  left out.
- The operationId is `#[Operation(operationId:)]` or the route's name; the
  method joins it when the route documents several, and the variant's index
  when it is not the shortest. A route without either has no operationId.
- The handler's attributes, `#[Operation]`, `#[Parameter]`,
  `#[RequestBody]`, `#[Response]`, `#[Tag]` on its class and
  `#[Undocumented]`, are read from a controller method, the `__invoke()` of
  an invokable class, or a closure. A path parameter declared by
  `#[Parameter]` replaces the router's description of it.
- Only `Integration\Router` imports kariricode/router; the model, the
  generator and the writer know no router.

## Consequences

- A route added to the router appears in the next document, with its path
  parameters, even before its handler declares anything.
- Two routes whose templates differ only in parameter names, which the
  router tells apart by type, are one path for OpenAPI and fail (OA_3822).
- A route's host or scheme binding is not expressed, and the fallback route
  is not documented (README, Limits).

## Alternatives Considered

- **Scan controllers for attributes, without the router.** Rejected: the
  paths would be declared twice, in the routes and in the attributes, and
  drift.
- **One path per pattern, with the optional parts as optional parameters.**
  Rejected: OpenAPI requires every path parameter, so the variants are
  separate paths.
- **Document HEAD for GET routes.** Rejected: the router answers it
  implicitly; documenting it doubles every read operation.

## References

- OpenAPI Specification 3.1.2, Paths Object, Path Templating, Operation
  Object.
- kariricode/router SPEC-001 §3 (patterns) and RouteParameterType.
- ADR-002 (the schemas of the bodies).

## Amendment — 3.2.0 (2026-12-28)

A closure made from a method, `$controller->show(...)`, is read with the class of
the method, as the pair of class and method is: the `#[Tag]`s and the
`#[Undocumented]` of the class count. Up to 3.1.5 they did not, so a route of an
`#[Undocumented]` class was described when its handler was given that way. That
such a route now leaves the document belongs to the exception that ADR-008 makes
to the compatibility promise, for the same reason. An anonymous closure belongs to
no class and is read from its own attributes, as before.

## Amendment — 4.0.0 (2027-01-01): an inherited #[Undocumented], and nothing lost

- `#[Undocumented]` counts on the class of the handler, on the classes it extends and the
  interfaces it implements, and on the method in each of them. PHP inherits no attribute,
  and the others still are not: a summary or a response describes one method. This one
  keeps something private, and a class that extended an internal controller published all
  of its routes. The same holds for a property (ADR-002).
- Several `#[Response]` of one status become one response with a media type each, in the
  order given. Of two, only the last one was written. What one response cannot hold is
  refused with OA_3829: one media type twice, no body twice, and two descriptions.
- Two `#[Parameter]` with one name and place are refused with OA_3824, as `Operation`
  refuses them. Of two, only the last one was written.
