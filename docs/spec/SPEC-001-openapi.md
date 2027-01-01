# SPEC-001 — kariricode/openapi

**Version:** 3.x · **Spec:** KaririCode 4.11.0 · **ARFA:** 1.3, level 1 · **ASVS:** 5.0, level 1
**Date:** 2026-12-18

## 1. Scope

kariricode/openapi builds OpenAPI 3.1.2 descriptions of an API and writes
them as JSON. The paths come from a kariricode/router registry, the schemas
from PHP types, the rest of each operation from attributes on its handler;
a description can also be built by hand. Every object checks the rules the
specification states for it when it is built (ADR-001).

Dependencies: `kariricode/exception` ^3.0, for the Configuration family
base and the OA block (ADR-006), and `kariricode/router` ^6.0, imported only
under `Integration\Router` (ADR-003).

## 2. Types

| Type | Kind | Role |
|---|---|---|
| `Document` | final readonly | the description: info, servers, paths, components, security, tags; `with*()` checks the rules that span it |
| `Core\Model\Info`, `Contact`, `License`, `Server`, `Tag` | final readonly | what the API is, who answers for it, where it is served, how its operations group |
| `Core\Model\PathItem` | final readonly | the operations of one path, by method |
| `Core\Model\Operation` | final readonly | one method on one path: id, texts, tags, parameters, body, responses, deprecation, security |
| `Core\Model\Parameter` | final readonly | a path, query, header or cookie parameter with its schema |
| `Core\Model\RequestBody`, `Response`, `MediaType`, `Header` | final readonly | bodies by media type, responses by status, response headers |
| `Core\Model\Components` | final readonly | schemas and security schemes by name |
| `Core\Model\SecurityScheme`, `OAuthFlow`, `SecurityRequirement` | final readonly | how a client proves who it is, and which schemes an operation asks for |
| `Core\Model\Schema` | final readonly | a JSON Schema 2020-12 schema: named constructors, `with*()` refinements, `references()` |
| `Core\Model\Text`, `Core\Model\JsonValue` | final readonly, `@internal` | the rules the model shares: non-empty texts, values JSON can carry |
| `Enum\OperationMethod`, `ParameterLocation`, `ScalarType` | enum, string-backed | the eight methods of a path item; the four parameter locations; the four JSON scalar types an attribute can name |
| `Attribute\Operation`, `Parameter`, `RequestBody`, `Response`, `Tag`, `Undocumented` | attribute | what a route handler, or its class, declares |
| `Attribute\Property`, `Component` | attribute | what a public property, or a class, adds to its schema |
| `Core\Generator\SchemaGenerator` | final readonly | JSON Schema from a PHP type |
| `Core\Generator\GeneratedSchema` | final readonly | the schema of a type and the components it needs; `into()` adds them to a document |
| `Core\Generator\Registrations` | final, `@internal` | the components one `generate()` call has claimed and defined |
| `Core\Generator\Hidden` | final readonly, `@internal` | whether `#[Undocumented]` holds for a method or a property |
| `Integration\Router\RouteDescriber` | final readonly | a document's paths from a router's routes |
| `Integration\Router\HandlerAttributes` | final readonly, `@internal` | the attributes read from one route handler |
| `Core\Writer\JsonWriter` | final readonly | the document as JSON, with references and security requirements resolved |
| `Exception\OaCode` | enum, int-backed | the codes of block 3800–3899 |
| `Exception\OpenApiException` | interface | the marker every exception implements; `$errorCode` |
| `Exception\DocumentException`, `SchemaException` | interface | the blocks of the model and the document, and of PHP types |
| `Exception\EmptyTextException` … `UnsupportedTypeException` | final, Configuration family | one per code, 26 in all (§8) |

## 3. The model

- **Texts.** A required text is not empty; an optional one that is given is
  not empty either (OA_3800).
- **Info.** Title and version are required. **License**: a name, and an SPDX
  identifier or a URL, not both (OA_3809).
- **Paths.** A path starts with "/" and writes each parameter as `{name}`,
  once; braces appear nowhere else (OA_3802). Two paths whose templates
  differ only in parameter names are one path for OpenAPI and are refused
  (OA_3822).
- **Path items.** Keys are the lowercase methods get, put, post, delete,
  options, head, patch and trace (OA_3810). An operation is added to a path
  and method once (OA_3820). Parameters are not shared at the path level:
  each operation lists its own.
- **Operations.** Parameters are unique by location and name (OA_3824). The
  path parameters of an operation are exactly the names of its path's
  template (OA_3823), unless the path item has no operation. Response keys
  are status codes from 100 to 599, ranges `1XX` to `5XX`, or `default`
  (OA_3803). An operationId is unique in the document (OA_3821). `security`
  null takes the document's requirements; an empty list makes the operation
  public.
- **Parameters.** A path parameter is required (OA_3805); `Parameter::path()`
  makes it so.
- **Bodies.** A request body has at least one media type; content keys are
  `type/subtype`, `*` allowed for either part, with parameters after ";"
  (OA_3804). A response has a description; header names are not empty.
- **Components.** Names match `^[a-zA-Z0-9.\-_]+$` (OA_3801). Adding a
  different definition under a taken name fails (OA_3825); adding the same
  one again changes nothing. Tag names are unique the same way.
- **Security schemes.** An API key travels in a query parameter, a header or
  a cookie; an HTTP scheme names its scheme; an OAuth 2.0 scheme has at
  least one flow, keyed implicit, password, clientCredentials or
  authorizationCode, each with the URLs its flow needs: implicit an
  authorization URL, password and clientCredentials a token URL,
  authorizationCode both (OA_3806).

## 4. Schema

`Schema::$keywords` holds the keywords JsonWriter writes. Named
constructors: `any()`, `string()`, `integer()`, `number()` (each with an
optional format), `boolean()`, `null()`, `array()`, `object()`, `ref()`,
`enum()`, `allOf()`, `anyOf()`, `oneOf()`. `enum()` takes the type its
values share: strings `string`, integers `integer`, integers and floats
`number`, booleans `boolean`; mixed values take none.

- `nullable()` adds `"null"` to the type and null to the enum; a reference or
  a composition becomes `anyOf [schema, {"type": "null"}]`; `{}` stays `{}`.
- Lengths and item counts are 0 or more and a lower bound never passes its
  upper bound; a lower bound of 0 is not written. `withMinimum()` and
  `withMaximum()` set the inclusive or the exclusive keyword and remove the
  other; equal bounds pass unless one is exclusive. `multipleOf` is above 0.
  Numbers are finite (OA_3807).
- Defaults, examples and enum values are null, booleans, integers, finite
  floats, strings, or arrays of them (OA_3808).
- `object()` refuses a required name it does not define; compositions need a
  schema (OA_3807).
- `references()` lists the component names the schema and the schemas
  inside it refer to.

## 5. Schemas from PHP types

`SchemaGenerator::generate()` takes a class, an enum or a built-in type name
(`string`, `int`, `float`, `bool`, `true`, `false`, `null`, `array`, `mixed`,
and `integer`, `number`, `boolean`) and returns a `GeneratedSchema`.

| PHP type | Schema |
|---|---|
| `int`, `float`, `string`, `bool` | the JSON type |
| `true`, `false` | `enum: [true]`, `enum: [false]` |
| `null` | `{"type": "null"}` |
| `?T`, `T\|null` | `T->nullable()` |
| `A\|B` | `anyOf [A, B]`, with `{"type": "null"}` when null is a member |
| `array` | `{"type": "array"}`, its items from `#[Property(items:)]` |
| `mixed`, no type | `{}` |
| `self`, `static` | the declaring class |
| `DateTimeInterface` and its classes | `string`, format `date-time` |
| backed enum | component: the values, the type they share, the description of `#[Component]` |
| class | component: an object of its public, non-static properties, in declaration order |

- A component is named after the short class name or `#[Component(name:)]`
  (OA_3801 when it is not a component name). The name is claimed before the
  schema is built, so a cycle yields a reference. Two types for one name
  fail (OA_3842).
- A property is required when it has no default value; a promoted property
  reads the default of its constructor parameter.
- `#[Property]`: `name` replaces the JSON name; `description`, `format`,
  `pattern`, `examples`, `deprecated`, `minimum`, `maximum`, `minLength` and
  `maxLength` refine the schema; `items` gives the items of an array
  property and fails on any other (OA_3843). `#[Undocumented]` leaves the
  property out, also where it is on the property of a class or an interface
  that the class extends or implements.
- A type that is neither built in nor loaded fails with OA_3840; callable,
  void, never, iterable, object, closures, generators, pure enums,
  intersections and interfaces fail with OA_3841.

## 6. Paths from the router

`RouteDescriber::describe(Router, Document)` adds, for each route in the
router's order:

1. **Methods.** The methods OpenAPI 3.1 describes, in the route's order; the
   HEAD of a route that also answers GET is left out. A route left with no
   method is left out, and so is one whose handler carries `#[Undocumented]`,
   or whose class does, or a class it extends or an interface it implements,
   on itself or on the method (ADR-003). One whose handler cannot be read is
   refused (OA_3830), or given to `$unreadable` and left out (ADR-008).
2. **Variants.** One path template per level of the pattern: the literal
   text, and `{name}` for each parameter, shortest first.
3. **Path parameters.** For each name of the variant: the handler's
   `#[Parameter]` of that name in the path, or a required string, integer
   with minimum 0, slug pattern, uuid format, or anchored `regex(...)`
   pattern, by the placeholder's type.
4. **The operation.** Summary, description, deprecation and security from
   `#[Operation]`; tags from the class's `#[Tag]` then `#[Operation]`, each
   once; the other `#[Parameter]`s after the path parameters; the body from
   `#[RequestBody]`; the responses from `#[Response]`, by status, several of one
   status joined by media type. One media type twice, no body twice or two
   descriptions fail (OA_3829), and so does a parameter given twice (OA_3824).
   A class or
   an enum named by an attribute goes through `SchemaGenerator`, and its
   components join the document; one component name holds one PHP type
   across all routes (OA_3842).
5. **operationId.** `#[Operation(operationId:)]` or the route's name; then
   `.<method>` when the route documents several methods, then `.<n>` for the
   variant n > 0. Without either, no operationId.

A handler is read from `[Class, 'method']`, `'Class::method'`, an invokable
class's name, or a closure, with the class when the closure is made from a
method; one that names no loaded class or method, such as a service id, cannot
be read (ADR-008).

## 7. Writing

`JsonWriter::write(Document)` returns the JSON, indented with four spaces
unless `pretty` is false, with slashes and Unicode unescaped and the zero
fraction of floats kept.

- Fields in the order the specification lists them; schema keywords in the
  order `$ref`, `title`, `description`, `type`, `format`, `enum`, `default`,
  `examples`, `multipleOf`, `minimum`, `exclusiveMinimum`, `maximum`,
  `exclusiveMaximum`, `minLength`, `maxLength`, `pattern`, `items`,
  `minItems`, `maxItems`, `uniqueItems`, `properties`, `required`,
  `additionalProperties`, `allOf`, `anyOf`, `oneOf`, `deprecated`,
  `readOnly`, `writeOnly`; a single type as a string, several as an array.
- Paths, operations' responses and servers in the order given; operations
  in the order of `OperationMethod`; components sorted by name.
- Nothing written for an absent field; `{}` for an empty map that OpenAPI
  requires as an object (`paths`, a media type without schema, OAuth
  scopes, an empty security requirement). A map by name is an object whatever
  its names are, digits included (ADR-001).
- Before writing: every schema reference resolves (OA_3826) and every
  security requirement names a scheme (OA_3827). Text that is not UTF-8
  fails with OA_3828.

## 8. Errors

Block 3800–3899, prefix OA, registered in kariricode/exception's
CODE-BLOCKS.md: 3800–3819 the model, 3820–3839 the document, 3840–3859 PHP
types, 3860–3899 unused. Each code has its own final class on the
Configuration base of kariricode/exception, whose private constructor fixes
the code, built only by its named constructors, one per rule, which take no
text (Specification 4.8.1 §8.4, ADR-007). `DocumentException` takes the
failures of 3800–3830 and `SchemaException` those of 3840–3843; every
exception implements `OpenApiException`. Messages state the rule and name
the field, the path, the component or the PHP type, quoted; what varies is
typed data on the failure (ADR-006, ADR-007; NamedConstructorsTest,
ExceptionShapeTest).

## 9. Compatibility

63 types are `@api`; `Text`, `JsonValue`, `Registrations`, `Hidden` and
`HandlerAttributes` are `@internal`. Within 4.x the API, the codes and the
JSON a given input produces do not change, except for a fix that a minor
release lists; messages and performance may (ADR-005).