# KaririCode OpenAPI

[![CI](https://github.com/KaririCode-PHP/openapi/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/openapi/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/openapi)](https://packagist.org/packages/kariricode/openapi)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

OpenAPI 3.1 documents from the routes and the classes an application already has.

A description written apart from the code drifts away from it. This library
builds the description from what the application already declares: its
kariricode/router routes, its PHP classes and enums, and a few attributes on
the handlers. With it you publish the reference of an API, feed Swagger UI,
Redoc or a client generator, keep an `openapi.json` in the repository and let
CI show when the API changes, or build a document by hand for an API that has
no router.

It runs in plain PHP, at build time or in a command: no framework and no
running service. A document that breaks a rule of the model is refused with a
coded error while it is built or written, before a tool reads it.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Documenting a route](#documenting-a-route)
- [Schemas from PHP types](#schemas-from-php-types)
- [A document by hand](#a-document-by-hand)
- [Writing the document](#writing-the-document)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Upgrading from 3.x](#upgrading-from-3x)
- [Upgrading from 2.x](#upgrading-from-2x)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

The library has one immutable model of an OpenAPI 3.1.2 document and three
ways to fill it: from the routes, from PHP types, and by hand. They combine:
the router gives the paths, and you add the servers, the security schemes and
what no route shows. A writer turns the document into JSON.

| You want to … | Use | See |
|---|---|---|
| document the routes an application serves | the route describer and attributes | [Usage](#usage) |
| describe parameters, bodies, responses and security of a route | attributes on its handler | [Documenting a route](#documenting-a-route) |
| get JSON Schema from DTOs and enums, with or without routes | the schema generator | [Schemas from PHP types](#schemas-from-php-types) |
| describe an API that has no router | the model | [A document by hand](#a-document-by-hand) |
| export `openapi.json` with a console command and test it | the recipe of `kcli add openapi` | [Writing the document](#writing-the-document) |
| review API changes in a pull request | the writer, which gives the same JSON for the same input | [Writing the document](#writing-the-document) |

What stays in your application: serving the file and deciding who may read
it, the documentation UI, and checking requests against the description,
which this package does not do. The routes themselves belong to
[kariricode/router](https://github.com/KaririCode-PHP/router).

## Features

- **Paths from the router.** Each route gives its path, its methods, its name
  as operationId and its typed parameters; optional parts become one path
  per variant, and routes marked as undocumented stay out
  ([Documenting a route](#documenting-a-route),
  [ADR-003](docs/adr/ADR-003-paths-from-the-router.md)).
- **Attributes on handlers.** Summary, tags, deprecation and security of the
  operation; query, header and cookie parameters; the request body; the
  responses by status. They work on controller methods, invokable classes and
  closures ([Documenting a route](#documenting-a-route)).
- **Schemas from PHP types.** Classes, backed enums, nullable and union
  types, dates and lists become JSON Schema 2020-12, with descriptions,
  bounds, patterns and examples from attributes
  ([Schemas from PHP types](#schemas-from-php-types),
  [ADR-002](docs/adr/ADR-002-schemas-from-php-types.md)).
- **The model.** Info, servers, tags, paths, parameters, bodies, responses
  with headers, components and a schema builder with `allOf`, `anyOf` and
  `oneOf` ([A document by hand](#a-document-by-hand)).
- **Security schemes.** API key, HTTP (basic, bearer and others), mutual TLS,
  OAuth 2.0 flows with scopes, and OpenID Connect; as the default of the
  document or per operation ([A document by hand](#a-document-by-hand)).
- **Checks while building.** Each object checks its own rules, and the
  document the rules that span it: unique operationIds, path parameters that
  match the template, no two paths that differ only in parameter names
  ([Errors](#errors),
  [ADR-001](docs/adr/ADR-001-an-immutable-model-written-as-json.md)).
- **Deterministic JSON.** Pretty or compact, with fields in the order of the
  specification and components sorted by name; every reference and security
  requirement must resolve ([Writing the document](#writing-the-document),
  [ADR-005](docs/adr/ADR-005-the-compatibility-promise.md)).
- **Console recipe.** For an application made with `kcli new`, an
  `openapi:export` command, its configuration and its test
  ([Writing the document](#writing-the-document)).
- **Typed errors.** One exception class and one stable code per broken rule,
  with the path, the field or the type at fault as data ([Errors](#errors)).

## Requirements

- PHP ^8.4
- `kariricode/exception` ^3.0 and `kariricode/router` ^6.0, which Composer
  installs: router 6.0.3 or later, the first that accepts Exception 3. Only the
  route describer reads the router

## Installation

```bash
composer require kariricode/openapi
```

## Usage

Describe the routes of a router, with what their handlers declare, and
write the document as JSON:

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Writer\JsonWriter;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Integration\Router\RouteDescriber;
use KaririCode\Router\Core\RouteRegistry;

final readonly class Book
{
    public function __construct(
        public int $id,
        #[OA\Property(description: 'Title as printed', maxLength: 200)]
        public string $title,
        public ?DateTimeImmutable $publishedAt = null,
    ) {}
}

#[OA\Tag('Books')]
final class BookController
{
    #[OA\Operation(summary: 'One book')]
    #[OA\Response(200, 'The book', Book::class)]
    #[OA\Response(404, 'No such book')]
    public function show(int $id): Book
    {
        return new Book($id, 'Structure and Interpretation of Computer Programs');
    }
}

$router = new RouteRegistry();
$router->get('/books/{id:int}', [BookController::class, 'show'], 'books.show');

$document = new Document(new Info('Bookstore API', '1.0.0'))
    ->withServer(new Server('https://api.example.com'));
$document = new RouteDescriber()->describe($router, $document);

$json = new JsonWriter()->write($document);
echo $json;

$book = json_decode($json, true)['components']['schemas']['Book'];
assert($document->paths['/books/{id}']->operations['get']->operationId === 'books.show');
assert($book['required'] === ['id', 'title']);
```

The document holds the path `/books/{id}` with a `get` operation whose
operationId is the route's name, `books.show`; a required path parameter
`id`, an integer of at least 0, as `{id:int}` matches; the two responses;
and the component `Book`, with `id` and `title` required, because the class
cannot be built without them.

Build the document once and serve the file, at deploy time or behind a
cache:

```php
// illustrative — the document is built once, then read from disk
file_put_contents(__DIR__ . '/public/openapi.json', $json);
```

## Documenting a route

`RouteDescriber` takes from each route its path, its methods and its name,
and from the handler, a controller method, an invokable class or a
closure, what its attributes say. A route whose handler declares nothing
still appears, with its path parameters. One whose handler cannot be read, such as
a service id, is refused, because it may be one that `#[OA\Undocumented]` hides;
give `RouteDescriber` a closure to leave such routes out and learn which they are
([Limits](#limits)).

| Attribute | On | Gives the operation |
|---|---|---|
| `#[OA\Operation]` | method, closure | summary, description, operationId, tags, deprecation, security |
| `#[OA\Parameter]` | method, closure; repeatable | a query, header or cookie parameter; on a path parameter, its description and type |
| `#[OA\RequestBody]` | method, closure | the body: a class, an enum or a scalar type, as a list or not |
| `#[OA\Response]` | method, closure; repeatable | a response by status: its description and its body; repeat it with the same description for another media type of the status |
| `#[OA\Tag]` | class; repeatable | tags for every route of a controller |
| `#[OA\Undocumented]` | class, method, closure | leaves the route out, also in a class that extends the one it is on |

The router's parameter types become schemas:

| Placeholder | Schema |
|---|---|
| `{id:int}` | `integer`, minimum 0 |
| `{s:slug}` | `string`, pattern `^[a-z0-9]+(?:-[a-z0-9]+)*$` |
| `{u:uuid}` | `string`, format `uuid` |
| `{name}`, `{x:string}`, `{p:any}` | `string` |
| `{d:regex(\d{4})}` | `string`, pattern `^(?:\d{4})$` |

A pattern with optional parts becomes one path per variant, shortest
first: `/archive[/{year:int}]` gives `/archive` and `/archive/{year}`. The
operationId is the route's name, or the one `#[OA\Operation]` gives; the
method joins it when the route answers several, and the variant when it is
not the shortest: `books.update.put`, `archive.1`. The HEAD that the router
adds to a GET route is left out, and so is a method OpenAPI 3.1 cannot
describe, such as a gRPC call.

```php
use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Writer\JsonWriter;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;
use KaririCode\OpenApi\Integration\Router\RouteDescriber;
use KaririCode\Router\Core\RouteRegistry;

enum Status: string
{
    case Draft = 'draft';
    case Published = 'published';
}

final readonly class NewBook
{
    public function __construct(public string $title, public Status $status = Status::Draft) {}
}

final class Catalogue
{
    #[OA\Operation(summary: 'Search', security: [])]
    #[OA\Parameter('q', description: 'Words of the title')]
    #[OA\Parameter('page', type: ScalarType::Integer)]
    #[OA\Parameter('status', type: Status::class)]
    #[OA\Parameter('X-Request-Id', ParameterLocation::Header)]
    #[OA\Response(200, 'The books found', NewBook::class, list: true)]
    public function search(): void {}

    #[OA\Operation(summary: 'Add a book', security: ['bearer'])]
    #[OA\RequestBody(NewBook::class)]
    #[OA\Response(201, 'Added', NewBook::class)]
    #[OA\Response(422, 'Not a book', ScalarType::String, contentType: 'text/plain')]
    public function add(): void {}

    #[OA\Undocumented]
    public function health(): void {}
}

$router = new RouteRegistry();
$router->get('/books', [Catalogue::class, 'search'], 'books.search');
$router->post('/books', [Catalogue::class, 'add'], 'books.add');
$router->get('/health', [Catalogue::class, 'health']);

$document = new Document(new Info('Catalogue', '1.0.0'))
    ->withSecurityScheme('bearer', SecurityScheme::bearer('JWT'));

echo new JsonWriter()->write(new RouteDescriber()->describe($router, $document));
```

## Schemas from PHP types

`SchemaGenerator` reads the public properties of a class, in declaration
order, promoted properties included:

| PHP type | JSON Schema |
|---|---|
| `int`, `float`, `string`, `bool` | `integer`, `number`, `string`, `boolean` |
| `true`, `false` | `enum: [true]`, `enum: [false]` |
| `?T` | `T` with `"null"` among its types, or `anyOf [T, null]` for a reference |
| `A\|B` | `anyOf [A, B]` |
| `array` | `array`; `#[OA\Property(items: ...)]` gives its items |
| `mixed`, no type | `{}` |
| `DateTimeInterface` and its classes | `string`, format `date-time` |
| a backed enum | an enum component of its values |
| a class | an object component, by reference |

A property is required when it has no default value, its own or its
constructor parameter's. `#[OA\Property]` adds a JSON name, a description,
a format, examples, bounds and a pattern; `#[OA\Component]` names and
describes a component; `#[OA\Undocumented]` leaves a property out, also where a
class that extends the one it is on declares the property again, and has no effect on
a class that is read for its schema. A class that refers to itself
gets a reference, not an endless descent.

```php
use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Document;

#[OA\Component(name: 'Category', description: 'A node of the catalogue tree')]
final class CategoryNode
{
    public ?CategoryNode $parent = null;

    /** @var list<CategoryNode> */
    #[OA\Property(items: CategoryNode::class)]
    public array $children = [];

    #[OA\Property(examples: ['Fiction'])]
    public string $name = '';

    #[OA\Undocumented]
    public string $cacheKey = '';
}

$category = new SchemaGenerator()->generate(CategoryNode::class);
$document = $category->into(new Document(new Info('Catalogue', '1.0.0')));

var_dump(array_keys($document->components->schemas));   // ['Category']
var_dump($category->schema->keywords);                   // ['$ref' => '#/components/schemas/Category']
```

## A document by hand

The model is the whole of what the writer writes, so a document can be
built, or completed, without a router:

```php
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\License;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Core\Writer\JsonWriter;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\OperationMethod;

$author = Schema::object(
    ['id' => Schema::integer('int64'), 'name' => Schema::string()->withLength(1, 120)],
    required: ['id', 'name'],
);

$document = new Document(new Info('Authors', '2.0.0', license: new License('MIT', identifier: 'MIT')))
    ->withTag(new Tag('Authors', 'The people behind the books'))
    ->withSchema('Author', $author)
    ->withSecurityScheme('bearer', SecurityScheme::bearer('JWT'))
    ->withSecurity(new SecurityRequirement(['bearer' => []]))
    ->withOperation('/authors/{id}', OperationMethod::Get, new Operation(
        operationId: 'authors.show',
        tags: ['Authors'],
        parameters: [Parameter::path('id', Schema::integer()->withMinimum(1))],
        responses: [
            200 => Response::json('The author', Schema::ref('Author')),
            404 => new Response('No such author'),
        ],
    ));

echo new JsonWriter(pretty: false)->write($document);
```

## Writing the document

`JsonWriter` writes the fields of each object in the order the
specification lists them, the keywords of a schema in one fixed order,
paths and responses in the order they were added and components sorted by
name; a field that holds nothing is left out, and a map that must be an
object is written `{}` when it is empty. Before it writes, it checks what
the document cannot check while it grows, since a part may be added before
what it refers to: every `$ref` names a schema of the components (OA_3826)
and every security requirement a security scheme (OA_3827).

In an application that `kcli new` created, `kcli add openapi` writes
`src/Console/OpenApiExportCommand.php`, `config/packages/openapi.php` and
`tests/OpenApiExportTest.php`. The test runs the registered command in-process
and checks that stdout and file export produce the same document.
`php bin/console openapi:export` then writes `public/openapi.json` from the
routes of `config/routes.php`, and `--output=-` prints it. The command
belongs to the application: its `document()` holds the title, version,
servers and security schemes, and `kcli remove openapi` takes the recipe files
back out while they are unchanged.

## Limits

- It writes OpenAPI 3.1.2 as JSON. YAML, the fields of OpenAPI 3.2 and a
  documentation UI are not part of it: a YAML tool converts the JSON, and a UI
  that supports OpenAPI 3.1 reads it ([ADR-001](docs/adr/ADR-001-an-immutable-model-written-as-json.md)).
- The attributes are declarations: the return type and the parameters of a
  handler are not read, no validation rule of another package is, and nothing
  checks that the handler answers what they say
  ([ADR-003](docs/adr/ADR-003-paths-from-the-router.md)).
- The attributes name security schemes as alternatives, without scopes. Response
  headers, the media types of a request body, OAuth scopes and schemes required
  together need an operation built by hand.
- A route whose handler cannot be read (a mistyped class or method, a class name
  without `__invoke()`, an interface, a function name, a service id) is refused with
  OA_3830, because its `#[OA\Undocumented]` cannot be read either. Name the class and
  method in the route, or leave such routes out and say so
  ([ADR-008](docs/adr/ADR-008-an-unreadable-handler-is-left-out.md)):

  ```php
  // illustrative — in the command that exports the document
  $describer = new RouteDescriber(unreadable: static function (RouteEntry $route): void {
      fwrite(STDERR, "Left out, its handler cannot be read: {$route->pattern}\n");
  });
  ```

- Of the attributes only `#[OA\Undocumented]` is inherited, because it keeps something
  private. Nothing takes it back: a class that extends a hidden one has no documented
  route ([ADR-003](docs/adr/ADR-003-paths-from-the-router.md)).
- Not modelled: webhooks, callbacks, links, Example Objects, encodings,
  external documentation, server variables, parameters shared at the path
  level, specification extensions (`x-`), and components other than schemas
  and security schemes ([ADR-001](docs/adr/ADR-001-an-immutable-model-written-as-json.md)).
- Every `with*()` of `Document` that adds something checks the whole document again, so
  the cost of building grows with the square of the number of operations: build the
  document once, not on every request ([ADR-001](docs/adr/ADR-001-an-immutable-model-written-as-json.md)).
- A route bound to a host or a scheme is documented under the document's
  servers, without the binding, so two routes that differ only in it cannot
  stand in one document (OA_3820); the fallback route is not documented
  ([ADR-003](docs/adr/ADR-003-paths-from-the-router.md)).
- `{p:any}` is documented as a string, although its values may hold "/",
  which OpenAPI does not allow unescaped in a path parameter; a
  `regex(...)` constraint is copied as written, and PCRE and the ECMA-262
  dialect of JSON Schema agree on common patterns, not on every one
  ([ADR-003](docs/adr/ADR-003-paths-from-the-router.md)).
- A PHP `array` is a JSON array; an associative array, a JSON object, needs
  a schema written by hand. Docblock types such as `@var list<Book>` and what
  `jsonSerialize()` returns are not read, and property names are written as
  declared or as `#[OA\Property(name:)]` says
  ([ADR-002](docs/adr/ADR-002-schemas-from-php-types.md)).

## Architecture

| Path | Files | Role |
|---|---|---|
| `src` | 1 | `Document`, the description and the rules that span it |
| `src/Core/Model` | 19 | the OpenAPI objects, `Schema`, and the internal rules `Text` and `JsonValue` |
| `src/Enum` | 3 | `OperationMethod`, `ParameterLocation`, `ScalarType` |
| `src/Attribute` | 8 | `Operation`, `Parameter`, `RequestBody`, `Response`, `Tag`, `Undocumented`, `Property`, `Component` |
| `src/Core/Generator` | 4 | `SchemaGenerator`, `GeneratedSchema`, and the internal `Registrations` and `Hidden` |
| `src/Integration/Router` | 2 | `RouteDescriber`, `HandlerAttributes`: the only code that imports kariricode/router |
| `src/Core/Writer` | 1 | `JsonWriter` |
| `src/Exception` | 30 | `OaCode`, `OpenApiException`, the interfaces `DocumentException` and `SchemaException`, and 26 final exceptions, one per code |
| `tests` | 46 | Unit, Integration (a real router, a validated document), Conformance |

Details: [docs/README.md](docs/README.md). Quality gates and measured
results: [QD-V4110](docs/quality/QD-V4110-COMPLIANCE.md). Working on the
package: [CONTRIBUTING.md](CONTRIBUTING.md). Security policy:
[SECURITY.md](SECURITY.md).

## Ecosystem

```text
kariricode/router ^6.0       RouteRegistry · RouteEntry · RoutePattern
    │ routes() read by
kariricode/openapi           RouteDescriber ─▶ Document ─▶ JsonWriter ─▶ openapi.json
    │ exceptions on                                               │ read by
kariricode/exception ^3.0  Configuration family · OA 3800–3899   Swagger UI · Redoc · client generators
```

The router depends on nothing here: only `Integration\Router` reads it, and
the model, the generator and the writer work without it. The document is
data, so serving it is the application's: a route that returns the file, a
static file on the web server, or a build artifact.

## Errors

Codes come from block 3800–3899, which CODE-BLOCKS.md of
`kariricode/exception` registers for kariricode/openapi under the prefix
OA. `$e->errorCode` is the `OaCode` case and `getCode()` its integer;
messages start with `[OA_38xx]`, name the rule and the field, the path, the
component or the PHP type at fault, and never a value a request carried
(Specification E-047); what varies is typed data on the failure, such as
`$path`, `$keyword`, `$name` or `$where`. Each code has its own final class
on the Configuration family base, built only by its named constructors, one
per rule; `DocumentException` and `SchemaException` are the interfaces of
their blocks, and every exception implements `OpenApiException`
([ADR-006](docs/adr/ADR-006-exceptions-and-the-oa-code-block.md),
[ADR-007](docs/adr/ADR-007-one-class-per-failure.md)). A broken document is
the application's own configuration: it fails while it is built or
written, before any request reads it.

| Code | Class | Interface | Family | Named constructors |
|---|---|---|---|---|
| OA_3800 | `EmptyTextException` | `DocumentException` | Configuration | `in()` |
| OA_3801 | `InvalidComponentNameException` | `DocumentException` | Configuration | `named()` |
| OA_3802 | `InvalidPathException` | `DocumentException` | Configuration | `notATemplate()`, `parameterNamedTwice()` |
| OA_3803 | `InvalidStatusCodeException` | `DocumentException` | Configuration | `forKey()` |
| OA_3804 | `InvalidMediaTypeException` | `DocumentException` | Configuration | `named()` |
| OA_3805 | `InvalidParameterException` | `DocumentException` | Configuration | `pathParameterNotRequired()` |
| OA_3806 | `InvalidSecuritySchemeException` | `DocumentException` | Configuration | `apiKeyInPath()`, `withoutFlows()`, `unknownFlow()`, `flowWithoutAuthorizationUrl()`, `flowWithoutTokenUrl()` |
| OA_3807 | `InvalidSchemaException` | `DocumentException` | Configuration | `requiredNotDefined()`, `emptyEnum()`, `emptyComposition()`, `emptyText()`, `notFinite()`, `multipleOfNotPositive()`, `negative()`, `lowerPastUpper()`, `minimumPastMaximum()` |
| OA_3808 | `InvalidJsonValueException` | `DocumentException` | Configuration | `inKeyword()` |
| OA_3809 | `InvalidLicenseException` | `DocumentException` | Configuration | `identifierAndUrl()` |
| OA_3810 | `InvalidMethodException` | `DocumentException` | Configuration | `named()` |
| OA_3820 | `DuplicateOperationException` | `DocumentException` | Configuration | `on()` |
| OA_3821 | `DuplicateOperationIdException` | `DocumentException` | Configuration | `named()` |
| OA_3822 | `AmbiguousPathException` | `DocumentException` | Configuration | `between()` |
| OA_3823 | `PathParameterMismatchException` | `DocumentException` | Configuration | `undeclared()`, `notInTemplate()` |
| OA_3824 | `DuplicateParameterException` | `DocumentException` | Configuration | `named()` |
| OA_3825 | `ComponentConflictException` | `DocumentException` | Configuration | `schemaDefinedTwice()`, `securitySchemeDefinedTwice()`, `tagDefinedTwice()` |
| OA_3826 | `UnresolvedReferenceException` | `DocumentException` | Configuration | `named()` |
| OA_3827 | `UnknownSecuritySchemeException` | `DocumentException` | Configuration | `named()` |
| OA_3828 | `UnencodableDocumentException` | `DocumentException` | Configuration | `from()` |
| OA_3829 | `DuplicateResponseException` | `DocumentException` | Configuration | `mediaTypeTwice()`, `withoutBodyTwice()`, `descriptionsDiffer()` |
| OA_3830 | `UnreadableHandlerException` | `DocumentException` | Configuration | `ofRoute()` |
| OA_3840 | `UnknownTypeException` | `SchemaException` | Configuration | `named()` |
| OA_3841 | `UnsupportedTypeException` | `SchemaException` | Configuration | `forCode()`, `forClosure()`, `forIterable()`, `forObject()`, `forInterface()`, `forPureEnum()`, `forIntersection()` |
| OA_3842 | `ComponentNameTakenException` | `SchemaException` | Configuration | `claimed()` |
| OA_3843 | `ItemsOnNonArrayException` | `SchemaException` | Configuration | `onProperty()` |

```php
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\OaCode;

try {
    new Info('', '1.0.0');
} catch (EmptyTextException $e) {
    var_dump($e->errorCode === OaCode::EmptyText);   // true
    echo $e->object, '.', $e->field, "\n";           // Info.title
    echo $e->getMessage(), "\n";                     // [OA_3800] Info needs a non-empty title.
}
```

## Upgrading from 3.x

- A route whose handler cannot be read was left out without a word and is refused now
  (`UnreadableHandlerException`, OA_3830). Correct the handler, or give `RouteDescriber`
  the closure `unreadable`, which receives each such route, to leave them out as 3.2 did
  ([Limits](#limits)).
- `#[OA\Undocumented]` holds for the classes that extend the one it is on, for the
  methods and properties that they declare again, and for those of an interface. Routes
  and properties that 3.x published leave the document: compare it with the one before.
- Two `#[OA\Response]` of one status become one response with both media types. 3.x wrote
  the last one. Two of one media type, two without a body and two with different
  descriptions are refused (`DuplicateResponseException`, OA_3829).
- Two `#[OA\Parameter]` of one name and place are refused (`DuplicateParameterException`,
  OA_3824). 3.x wrote the last one.
- The keys of the maps by name (`Components::$schemas`, `GeneratedSchema::$components`, the
  properties of a `Schema` and others) are typed `array-key`: PHP holds a name made of
  digits, such as `404`, as an integer. Cast a key that you read to a string.

## Upgrading from 2.x

3.0.0 gives each failure its own final class (ADR-007). The codes keep
their values and their family, Configuration; `DocumentException` and
`SchemaException` are interfaces now, so a `catch` of them keeps working.

| 2.x | 3.0 |
|---|---|
| `DocumentException::emptyText($object, $field)` | `EmptyTextException::in($object, $field)` |
| `DocumentException::invalidComponentName($name)` | `InvalidComponentNameException::named($name)` |
| `DocumentException::invalidPath($path)` | `InvalidPathException::notATemplate($path)`; a parameter named twice: `parameterNamedTwice($path, $parameter)` |
| `DocumentException::invalidStatusCode($key)` | `InvalidStatusCodeException::forKey($key)` |
| `DocumentException::invalidMediaType($mediaType)` | `InvalidMediaTypeException::named($mediaType)` |
| `DocumentException::pathParameterNotRequired($name)` | `InvalidParameterException::pathParameterNotRequired($name)` |
| `DocumentException::invalidSecurityScheme($rule)` | `InvalidSecuritySchemeException::apiKeyInPath()`, `withoutFlows()`, `unknownFlow($flow)`, `flowWithoutAuthorizationUrl($flow)`, `flowWithoutTokenUrl($flow)` |
| `DocumentException::invalidSchema($keyword, $rule)` | the nine rules of `InvalidSchemaException`, such as `negative($keyword)` and `requiredNotDefined($property)` |
| `DocumentException::invalidJsonValue($where)` | `InvalidJsonValueException::inKeyword($keyword)`, with `enum`, `default` or `examples` |
| `DocumentException::invalidLicense()` | `InvalidLicenseException::identifierAndUrl()` |
| `DocumentException::invalidMethod($method)` | `InvalidMethodException::named($method)` |
| `DocumentException::duplicateOperation($path, $method)` | `DuplicateOperationException::on($path, OperationMethod $method)` |
| `DocumentException::duplicateOperationId($operationId)` | `DuplicateOperationIdException::named($operationId)` |
| `DocumentException::ambiguousPath($path, $other)` | `AmbiguousPathException::between($path, $other)` |
| `DocumentException::pathParameterMismatch($path, $name)` | `PathParameterMismatchException::undeclared($path, $parameter)`, `notInTemplate($path, $parameter)` |
| `DocumentException::duplicateParameter($name, $location)` | `DuplicateParameterException::named($name, ParameterLocation $location)` |
| `DocumentException::componentConflict($kind, $name)` | `ComponentConflictException::schemaDefinedTwice($name)`, `securitySchemeDefinedTwice($name)`, `tagDefinedTwice($name)` |
| `DocumentException::unresolvedReference($name)` | `UnresolvedReferenceException::named($name)` |
| `DocumentException::unknownSecurityScheme($name)` | `UnknownSecuritySchemeException::named($name)` |
| `DocumentException::unencodable($previous)` | `UnencodableDocumentException::from($previous)`, with `$jsonError` |
| `SchemaException::unknownType($type)` | `UnknownTypeException::named($type)` |
| `SchemaException::unsupportedType($type, $reason)` | `UnsupportedTypeException::forCode()`, `forClosure()`, `forIterable()`, `forObject()`, `forInterface()`, `forPureEnum()`, `forIntersection()`, each with `$where` |
| `SchemaException::componentNameTaken($name, $taken, $type)` | `ComponentNameTakenException::claimed($name, $owner, $type)` |
| `SchemaException::itemsOnNonArray($property)` | `ItemsOnNonArrayException::onProperty($property)` |

- A few messages name more than before: the property that `required`
  names, the key of an unknown OAuth flow, and which side of a path
  template lacks a parameter. A flow of `authorizationCode` without both
  URLs reports the missing `authorizationUrl` first.
- `RouteDescriber` reads kariricode/router 6.0, which the package now
  requires.

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | OA 3800–3899 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 63 public types tagged `@api` are covered: within 4.x, a release does
not remove or rename a type, a public method, a public property, a
constant, an enum case or an attribute argument, and does not change a
signature in a way that breaks a caller (KaririCode Specification 4.11.0
§32.3). The 5 types tagged `@internal` are implementation: other packages
do not use them, and they may change in any release. The promise also
covers the codes of `OaCode` and the JSON a given input produces, so a
committed openapi.json changes within 4.x only when the routes or the
types do, or when a minor release lists a fix that changes it. Message texts
and performance are not part of the promise
([ADR-005](docs/adr/ADR-005-the-compatibility-promise.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`, [ADR-004](docs/adr/ADR-004-toolchain-through-kcode.md)):
`devkit.php` pins them, `devkit.lock` locks what they install, and they run
the configs committed at the root; nothing is in `require-dev`. Install once
the `kcode` release that `.github/workflows/ci.yml` pins by version and
SHA-256, then:

```bash
composer install    # the runtime dependencies, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan, fail-closed tests
composer sbom       # CycloneDX 1.5 to sbom.cdx.json
```

| Composer script | Runs | Checks |
|---|---|---|
| `cs-check`, `cs-fix` | `kcode cs:fix --check`, `kcode cs:fix` | PER Coding Style 3.0 |
| `phpstan` | `kcode run phpstan analyse` | PHPStan at level max, no baseline |
| `psalm` | `kcode run psalm` | Psalm at error level 1, no baseline |
| `complexity` | `kcode complexity` | the budgets of Spec §13 |
| `perf-audit` | `kcode perf:audit` | the loops of Spec §13.3 |
| `test`, `test-unit`, `test-integration`, `test-conformance` | `kcode test` | every suite, or one |
| `mutation` | `kcode run infection` | MSI and covered MSI of at least 80% |
| `check` | the scripts above, in CI order | every gate |
| `security` | `composer audit` of both locks, `kcode secret:scan`, `kcode test --group=fail-closed` | advisories, secrets, and that faults end in a refusal |
| `sbom` | `kcode sbom` | a CycloneDX 1.5 SBOM |
| `assure` | `kcode assure` | the gates of `check` and the dependency audit, as one decision |

`kcode spec:check` checks `composer.json` and the root configs against the
Specification, `kcode docs:examples:run` runs the PHP examples of this
README, and `kcode docs:verify`, `docs:lint` and `docs:references` check the
documentation, its links and their anchors.

## Documentation

- [SPEC-001: kariricode/openapi 3.x](docs/spec/SPEC-001-openapi.md)
- [Architecture decision records](docs/adr) (8)
- [QD-V4110-COMPLIANCE: kariricode/openapi 3.2.0](docs/quality/QD-V4110-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/openapi](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/openapi](docs/quality/QD-V460-COMPLIANCE.md)
- [KaririCode\OpenApi — Documentation](docs/README.md)

## Security

A description is a map of the API: `#[OA\Undocumented]` keeps internal
routes and fields out of it, a route whose handler cannot be read stays out
too, only public properties are read, and where the
document is served, and to whom, stays the application's decision (ASVS 5.0
V13.4.5). See [SECURITY.md](SECURITY.md) for the threat model.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/openapi/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
