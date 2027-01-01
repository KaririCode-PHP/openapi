# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| < 3.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/openapi/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The package runs at build time, in code the application's developers
write, and produces a document that others read. It defends four things:

| Threat | Defence |
|---|---|
| The description reveals what should stay private: an internal route, an admin operation, a field such as a password hash (CWE-200) | only routes the router serves and public properties are read; `#[Undocumented]` leaves out a handler, every route of a controller, or a property; the attribute also holds for the classes that extend the one it is on (ADR-003); a route whose handler cannot be read is refused, since it may carry the attribute (ADR-008) |
| A document that a tool misreads: a client generated against a reference that does not exist, a path parameter that is not required | each object checks the rules of OpenAPI 3.1.2 when it is built; references and security requirements resolve before the JSON is written (OA_3826, OA_3827) |
| A class that refers to itself sends the generator into an endless descent | a component name is claimed before its schema is built, and a second visit yields a reference (ADR-002) |
| Text that breaks the JSON or changes it: invalid UTF-8, a value with no JSON form | values are checked when they enter the model (OA_3808); invalid UTF-8 fails when written (OA_3828) instead of being replaced |

Out of scope, by design:

- Who may read the document. It is data the application serves, or does
  not: an internal API's description stays behind the same access control
  as the API, or out of production (ASVS 5.0 V13.4.5).
- The content of descriptions. Documentation UIs render descriptions as
  Markdown; they are written by the developers, and an application must not
  put a request's input in them.
- Validation of requests. The document describes the API; it does not
  enforce it.

## ASVS 5.0 requirement map

The package declares level 1; the row above it is listed because the
package exists for it. ASVS verifies applications, so each row names what the
package does and what stays with the application. The requirement texts are
summarized here; the authoritative wording is in
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0), chapters V1
and V13.

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.2.3 output encoding or escaping is used when JSON is built | 1 | `JsonWriter` builds arrays and leaves the JSON to `json_encode()`: no text or name can end its string, and one that is not UTF-8 is refused (OA_3828) | escape the document for HTML before writing it into a page | `JsonWriterTest::aTextCannotLeaveItsJsonString`, `JsonWriterTest::aTextThatIsNotUtf8IsRefused` |
| V13.4.5 documentation and monitoring endpoints are not exposed unless intended | 2 | documents only the routes and the public properties it is given, and leaves out what `#[Undocumented]` marks, also in a class that extends the marked one, and refuses a handler that it cannot read | serve the document only where it is intended, behind the API's own access control or not in production | `RouteDescriberTest::undocumentedHandlersAreLeftOut`, `RouteDescriberTest::whatAClassHidesAClassThatExtendsItDoesNotPublish`, `RouteDescriberTest::aRouteWhoseHandlerCannotBeReadIsRefused`, `SchemaGeneratorTest::aClassBecomesAReferenceToTheComponentsItNeeds`, `SchemaGeneratorTest::aClassThatRefersToItselfGetsAReferenceAndOnlyPublicInstanceProperties` |

## Supply chain

- Runtime dependencies: `kariricode/exception`, the Configuration family
  base and the code table, which builds on `kariricode/contract` alone; and
  `kariricode/router`, whose routes the describer reads, which depends on
  `kariricode/exception` alone.
- `composer.lock` is committed. `composer security` validates the manifest,
  audits the runtime lock and the toolchain lock (`.kcode/composer.lock`)
  for advisories, scans the tree for secrets and runs the fail-closed tests
  (alone: `kcode test --group=fail-closed`).
- `composer sbom` writes a CycloneDX document; CI keeps it as a build
  artifact.
- CI installs kcode with a verified checksum, pins every action by its full
  commit SHA and runs the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.11.0
  §32.2).
