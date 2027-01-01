<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Integration\Router;

use Closure;
use KaririCode\OpenApi\Attribute\Parameter as ParameterAttribute;
use KaririCode\OpenApi\Attribute\RequestBody as RequestBodyAttribute;
use KaririCode\OpenApi\Attribute\Response as ResponseAttribute;
use KaririCode\OpenApi\Core\Generator\GeneratedSchema;
use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
use KaririCode\OpenApi\Core\Model\MediaType;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\RequestBody;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;
use KaririCode\OpenApi\Exception\ComponentNameTakenException;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\DuplicateParameterException;
use KaririCode\OpenApi\Exception\DuplicateResponseException;
use KaririCode\OpenApi\Exception\SchemaException;
use KaririCode\OpenApi\Exception\UnreadableHandlerException;
use KaririCode\Router\Contract\Router;
use KaririCode\Router\Core\RouteEntry;
use KaririCode\Router\Enum\RouteParameterType;
use KaririCode\Router\ValueObject\RoutePattern;

/**
 * Fills a Document's paths from the routes of a kariricode/router Router,
 * so the routes an application serves are the operations it documents.
 * For each route it writes the path template, the path parameters with a
 * schema from their type, one operation per HTTP method, and an
 * operationId from the route's name; the attributes of the handler add the
 * rest: summary, tags, query and header parameters, the request body, the
 * responses and their schemas, which SchemaGenerator reads from the
 * classes they name.
 *
 *     {id:int}          integer, minimum 0
 *     {slug:slug}       string, pattern ^[a-z0-9]+(?:-[a-z0-9]+)*$
 *     {uuid:uuid}       string, format uuid
 *     {name}, {p:any}   string
 *     {d:regex(...)}    string, pattern ^(?:...)$
 *
 * A pattern with optional parts becomes one path per variant, shortest
 * first: /archive[/{year:int}] gives /archive and /archive/{year}. The HEAD
 * that the router adds to a GET route is left out; a method OpenAPI 3.1
 * cannot describe, such as a gRPC call, is left out; a handler marked
 * #[Undocumented], itself or through a class it extends, is left out
 * (ADR-003). One whose class or method is not found, a service id included,
 * may be marked and cannot be read: its route is refused, or left out and
 * given to $unreadable when that is set (ADR-008).
 *
 * Preconditions: the routes form a valid document: no two paths that
 * differ only in parameter names (OA_3822), unique route names, or names
 * given in #[Operation(operationId:)] (OA_3821), one class per component
 * name across all routes (OA_3842), one body per media type of a status
 * (OA_3829), and handlers that can be read (OA_3830) unless $unreadable
 * takes the others.
 *
 * Thread-safety: immutable; describe() keeps its state in locals.
 *
 * Side effects: none; reflection loads handler classes and the classes
 * they name through the autoloader.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class BookController
 * {
 *     public function show(int $id): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/books/{id:int}', [BookController::class, 'show'], 'books.show');
 * $document = new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 *
 * $operation = $document->paths['/books/{id}']->operations['get'];
 * assert($operation->operationId === 'books.show');
 * assert($operation->parameters[0]->name === 'id');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Paths Object and Path
 * Templating; kariricode/router SPEC-001 §3 (patterns); ADR-003;
 * ADR-008.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-templating
 *
 * @api
 */
final readonly class RouteDescriber
{
    /**
     * @param (Closure(RouteEntry): void)|null $unreadable receives each route whose handler cannot be read, which then
     *                                                     stays out of the document; without it such a route is refused
     */
    public function __construct(
        private SchemaGenerator $schemas = new SchemaGenerator(),
        private ?Closure $unreadable = null,
    ) {}

    /**
     * $document with an operation for each documented method of each route
     * of $router whose handler can be read, in the router's order, and the components they need.
     *
     * @throws DocumentException when the routes do not form a valid document
     * @throws SchemaException when a type a handler names has no JSON Schema
     */
    public function describe(Router $router, Document $document): Document
    {
        $origins = [];

        foreach ($router->routes() as $route) {
            [$document, $origins] = $this->route(route: $route, document: $document, origins: $origins);
        }

        return $document;
    }

    /**
     * @param array<array-key, string> $origins component name => the PHP type it came from, over all routes
     *
     * @return array{Document, array<array-key, string>}
     *
     * @throws DocumentException when the route breaks a rule of the document
     * @throws SchemaException when a type the handler names has no JSON Schema
     */
    private function route(RouteEntry $route, Document $document, array $origins): array
    {
        $attributes = HandlerAttributes::of($route->handler);
        $methods = self::methods($route->methods);

        if ($attributes->undocumented || $methods === [] || $this->leavesOut($route, $attributes)) {
            return [$document, $origins];
        }

        $generated = [];
        $responses = $this->responses($attributes->responses, $generated);
        $body = $attributes->requestBody === null ? null : $this->requestBody($attributes->requestBody, $generated);
        $parameters = $this->parameters($attributes->parameters, $generated);
        [$document, $origins] = self::merge(document: $document, generated: $generated, origins: $origins);

        foreach (self::variants($route->compiledPattern) as $index => [$path, $names]) {
            foreach ($methods as $method) {
                $operation = new Operation(
                    operationId: self::operationId(route: $route, attributes: $attributes, method: count($methods) > 1 ? $method : null, variant: $index),
                    summary: $attributes->operation?->summary,
                    description: $attributes->operation?->description,
                    tags: self::tags($attributes),
                    parameters: self::withPathParameters(pattern: $route->compiledPattern, names: $names, declared: $parameters),
                    requestBody: $body,
                    responses: $responses,
                    deprecated: $attributes->operation->deprecated ?? false,
                    security: self::security($attributes),
                );
                $document = $document->withOperation(path: $path, method: $method, operation: $operation);
            }
        }

        return [$document, $origins];
    }

    /**
     * Whether the handler cannot be read and $unreadable took the route.
     *
     * @throws DocumentException when nothing takes it
     */
    private function leavesOut(RouteEntry $route, HandlerAttributes $attributes): bool
    {
        if (!$attributes->unreadable) {
            return false;
        }

        if ($this->unreadable === null) {
            throw UnreadableHandlerException::ofRoute($route->pattern);
        }

        ($this->unreadable)($route);

        return true;
    }

    /**
     * @param list<string> $methods
     *
     * @return array<string, OperationMethod> the methods OpenAPI can describe, by name, without the HEAD of a GET route
     */
    private static function methods(array $methods): array
    {
        $documented = [];

        foreach ($methods as $method) {
            $operation = OperationMethod::tryFromHttp($method);

            if ($operation !== null) {
                $documented[$operation->value] = $operation;
            }
        }

        if (isset($documented['get'])) {
            unset($documented['head']);
        }

        return $documented;
    }

    /**
     * One path template per variant of the pattern, shortest first, with the
     * names of the parameters it holds.
     *
     * @return list<array{string, list<string>}>
     */
    private static function variants(RoutePattern $pattern): array
    {
        $variants = [];
        $path = '';
        $names = [];

        foreach ($pattern->levels as $level) {
            foreach ($level as [$kind, $text]) {
                $path .= $kind === 'literal' ? $text : '{' . $text . '}';
                $names = $kind === 'literal' ? $names : [...$names, $text];
            }

            $variants[] = [$path, $names];
        }

        return $variants;
    }

    /**
     * @param list<string> $names
     * @param list<Parameter> $declared the handler's parameters
     *
     * @return list<Parameter> the path parameters of the variant, then the handler's others
     *
     * @throws DocumentException when the handler declares one twice
     */
    private static function withPathParameters(RoutePattern $pattern, array $names, array $declared): array
    {
        $byKey = [];

        foreach ($declared as $parameter) {
            if (isset($byKey[$parameter->key()])) {
                throw DuplicateParameterException::named($parameter->name, $parameter->in);
            }

            $byKey[$parameter->key()] = $parameter;
        }

        $path = [];

        foreach ($names as $name) {
            $key = ParameterLocation::Path->value . ' ' . $name;
            $path[] = $byKey[$key] ?? Parameter::path($name, self::pathSchema($pattern, $name));
            unset($byKey[$key]);
        }

        $others = array_filter($byKey, static fn(Parameter $parameter): bool => $parameter->in !== ParameterLocation::Path);

        return [...$path, ...array_values($others)];
    }

    private static function pathSchema(RoutePattern $pattern, string $name): Schema
    {
        return match ($pattern->parameterTypes[$name] ?? null) {
            RouteParameterType::Int => Schema::integer()->withMinimum(0),
            RouteParameterType::Slug => Schema::string()->withPattern('^' . RouteParameterType::Slug->pattern() . '$'),
            RouteParameterType::Uuid => Schema::string('uuid'),
            RouteParameterType::String, RouteParameterType::Any => Schema::string(),
            null => Schema::string()->withPattern('^(?:' . ($pattern->parameterPatterns[$name] ?? '[^/]+') . ')$'),
        };
    }

    /**
     * The operationId: the #[Operation] id or the route's name, then the
     * method when the route has several, then the variant when it is not
     * the shortest. None when there is neither id nor name.
     */
    private static function operationId(RouteEntry $route, HandlerAttributes $attributes, ?OperationMethod $method, int $variant): ?string
    {
        $base = $attributes->operation->operationId ?? $route->name;

        if ($base === null) {
            return null;
        }

        $id = $method === null ? $base : $base . '.' . $method->value;

        return $variant === 0 ? $id : $id . '.' . $variant;
    }

    /**
     * @return list<string> the class's tags, then the operation's, each once
     */
    private static function tags(HandlerAttributes $attributes): array
    {
        return array_values(array_unique([...$attributes->tags, ...$attributes->operation->tags ?? []]));
    }

    /**
     * @return list<SecurityRequirement>|null
     */
    private static function security(HandlerAttributes $attributes): ?array
    {
        $schemes = $attributes->operation?->security;

        return $schemes === null
            ? null
            : array_map(static fn(string $scheme): SecurityRequirement => new SecurityRequirement([$scheme => []]), $schemes);
    }

    /**
     * @param list<ResponseAttribute> $attributes
     * @param list<GeneratedSchema> $generated the schemas the responses needed, appended to
     *
     * @return array<int|string, Response>
     *
     * @throws DocumentException when a response breaks a rule of the document
     * @throws SchemaException when a type has no JSON Schema
     */
    private function responses(array $attributes, array &$generated): array
    {
        $responses = [];

        foreach ($attributes as $attribute) {
            $content = $attribute->type === null
                ? []
                : [$attribute->contentType => new MediaType($this->body(type: $attribute->type, list: $attribute->list, generated: $generated))];
            $first = $responses[$attribute->status] ?? null;
            $responses[$attribute->status] = $first === null
                ? new Response($attribute->description, $content)
                : self::joined(attribute: $attribute, first: $first, content: $content);
        }

        return $responses;
    }

    /**
     * The response of a status with one more media type.
     *
     * @param array<string, MediaType> $content
     *
     * @throws DocumentException when one response cannot hold both
     */
    private static function joined(ResponseAttribute $attribute, Response $first, array $content): Response
    {
        if ($attribute->description !== $first->description) {
            throw DuplicateResponseException::descriptionsDiffer($attribute->status);
        }

        if ($content === [] && $first->content === []) {
            throw DuplicateResponseException::withoutBodyTwice($attribute->status);
        }

        $twice = array_key_first(array_intersect_key($content, $first->content));

        return $twice === null
            ? new Response($first->description, [...$first->content, ...$content])
            : throw DuplicateResponseException::mediaTypeTwice($attribute->status, $twice);
    }

    /**
     * @param list<GeneratedSchema> $generated
     *
     * @throws DocumentException when the body breaks a rule of the document
     * @throws SchemaException when its type has no JSON Schema
     */
    private function requestBody(RequestBodyAttribute $attribute, array &$generated): RequestBody
    {
        return new RequestBody(
            content: [$attribute->contentType => new MediaType($this->body(type: $attribute->type, list: $attribute->list, generated: $generated))],
            description: $attribute->description,
            required: $attribute->required,
        );
    }

    /**
     * @param list<ParameterAttribute> $attributes
     * @param list<GeneratedSchema> $generated
     *
     * @return list<Parameter>
     *
     * @throws DocumentException when a parameter breaks a rule of the document
     * @throws SchemaException when a type has no JSON Schema
     */
    private function parameters(array $attributes, array &$generated): array
    {
        $parameters = [];

        foreach ($attributes as $attribute) {
            $parameters[] = new Parameter(
                name: $attribute->name,
                in: $attribute->in,
                schema: $this->body(type: $attribute->type, list: false, generated: $generated),
                required: $attribute->required || $attribute->in === ParameterLocation::Path,
                description: $attribute->description,
            );
        }

        return $parameters;
    }

    /**
     * The schema of $type, as a list when $list is true; a class or an enum
     * adds what SchemaGenerator made of it to $generated.
     *
     * @param list<GeneratedSchema> $generated
     *
     * @throws SchemaException when the type has no JSON Schema
     */
    private function body(string|ScalarType $type, bool $list, array &$generated): Schema
    {
        if ($type instanceof ScalarType) {
            $schema = $type->schema();
        } else {
            $result = $this->schemas->generate($type);
            $generated[] = $result;
            $schema = $result->schema;
        }

        return $list ? Schema::array($schema) : $schema;
    }

    /**
     * @param list<GeneratedSchema> $generated
     * @param array<array-key, string> $origins
     *
     * @return array{Document, array<array-key, string>}
     *
     * @throws SchemaException when two PHP types claim one component name
     * @throws DocumentException when the document already holds another schema under a name
     */
    private static function merge(Document $document, array $generated, array $origins): array
    {
        foreach ($generated as $result) {
            foreach ($result->origins as $name => $type) {
                $owner = $origins[$name] ?? $type;

                if ($owner !== $type) {
                    throw ComponentNameTakenException::claimed(name: (string) $name, owner: $owner, type: $type);
                }

                $origins[$name] = $type;
            }

            $document = $result->into($document);
        }

        return [$document, $origins];
    }
}
