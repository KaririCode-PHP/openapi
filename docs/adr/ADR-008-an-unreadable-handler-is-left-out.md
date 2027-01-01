# ADR-008 — An Unreadable Handler Is Left Out

**Status:** Accepted
**Date:** 2026-12-28

## Context

`#[Undocumented]` on a handler or its class is what keeps an internal route
out of the document (ADR-003). `RouteDescriber` finds it by reflection. The
router accepts any string or pair as a handler, because the dispatcher
resolves it later: a mistyped method, a class that is not loaded or a service
id all make a valid route that reflection cannot read.

Until 3.1.5 such a handler counted as one without attributes. Its route was
described, so one wrong letter in an internal route published it, with no
error.

## Decision

- A handler that names no loaded class, or no method of it, counts as
  `#[Undocumented]`: its route is left out of the document. This holds for a
  service id too, since the class behind it may carry the attribute.
- `describe()` raises nothing for it. A new failure would stop applications
  that build their document today, which waits for a major version.
- This is an exception to the compatibility promise (ADR-005). Within a major
  version, a method of an `@api` type does not narrow what it accepts
  (KaririCode Specification 4.11.0 §32.3), and that rule makes no exception for
  security. `describe()` took such a route and described it; since 3.2.0 it
  leaves the route out. The change does not wait for 4.0, because until then
  documents would go on publishing routes that somebody meant to hide. The
  exception covers these handlers: a class or a method that does not exist, the
  name of a class without `__invoke()`, an interface, the name of a function,
  and a service id. The README names it under Compatibility.

## Consequences

- An internal route stays out of the document when its handler cannot be read.
  The cost of a typing mistake is a public operation that is missing, which the
  review of the document shows.
- The document of an application with unreadable handlers loses their routes,
  without an error. As ADR-005 asks for a change of the JSON, it comes in a
  minor release, and the changelog lists it and says what to do.
- An application that routes to service ids names the class and method in the
  route, or adds the operations by hand with `Document::withOperation()`.

## Alternatives Considered

- **Throw an exception.** Rejected within 3.x: `describe()` would fail for
  routes it accepts today. It is the better answer for the next major, since
  it names the route to correct.
- **Leave out a class name that does not load, and describe a service id.**
  Rejected: a mistyped invokable class and a service id are both strings that
  name no class, and either may hide an `#[Undocumented]` class.
- **Raise a PHP warning.** Rejected: the package writes nothing outside its
  return values, and many applications turn warnings into exceptions.

## References

- ADR-003 (the attributes of a handler); ADR-005 (what a minor may change).
- kariricode/router, `RouteEntry` (what a handler may be).
- KaririCode Specification 4.11.0 §24.2 (a fault in a security path ends in
  deny) and §32.3 (the compatibility promise).
- OWASP ASVS 5.0.0, V13.4.5; CWE-200.

## Amendment — 4.0.0 (2027-01-01): an unreadable handler is refused

- `describe()` throws `UnreadableHandlerException` (OA_3830), which names the pattern of
  the route. It is the answer that this record kept for the next major version: a route
  that left the document with no word was found only by who compared the two, and an
  export without any path ended with success.
- `RouteDescriber` takes a closure, `$unreadable`, that receives each such route. With
  it the routes stay out of the document, as in 3.2.0, and the caller learns which they
  are: a console command writes them to its error stream. An application whose
  container resolves service ids uses it.
- A route that has no method OpenAPI can describe is not reported: it would be left out
  with a handler that can be read, too.
