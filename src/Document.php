<?php

declare(strict_types=1);

namespace KaririCode\OpenApi;

use KaririCode\OpenApi\Core\Model\Components;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\PathItem;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\AmbiguousPathException;
use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\DuplicateOperationException;
use KaririCode\OpenApi\Exception\DuplicateOperationIdException;
use KaririCode\OpenApi\Exception\InvalidPathException;
use KaririCode\OpenApi\Exception\PathParameterMismatchException;

/**
 * An OpenAPI 3.1 description of an API: what it is (Info), where it is
 * served (servers), what it does (paths, by template and method), the
 * definitions it shares (components), the security every operation asks
 * for unless it says otherwise, and the tags that group its operations.
 * JsonWriter writes it; RouteDescriber fills its paths from a router.
 *
 * Each with*() method returns a new document and checks it, so a document
 * that exists breaks none of the rules below.
 *
 * Preconditions: each path starts with "/" and writes each parameter as
 * {name}, once (OA_3802); no two paths differ only in parameter names
 * (OA_3822); every operation declares, as path parameters, exactly the
 * names its path template holds (OA_3823); operationIds are unique
 * (OA_3821); tag names are unique (OA_3825). References to components and
 * names of security schemes resolve when the document is written, since
 * either may be added after the other (JsonWriter).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Core\Model\Server;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withServer(new Server('https://api.example.com'))
 *     ->withSchema('Book', Schema::object(['id' => Schema::integer()], required: ['id']))
 *     ->withOperation('/books/{id}', OperationMethod::Get, new Operation(
 *         operationId: 'books.show',
 *         parameters: [Parameter::path('id', Schema::integer())],
 *         responses: [200 => Response::json('The book', Schema::ref('Book'))],
 *     ));
 *
 * assert(str_contains(new JsonWriter(pretty: false)->write($document), '"/books/{id}":{"get"'));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, OpenAPI Object, Paths Object
 * and Path Templating; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#openapi-object
 *
 * @api
 */
final readonly class Document
{
    /** The version of the OpenAPI Specification the document follows. */
    public const string OPENAPI = '3.1.2';

    private const string PATH = '/\A\/(?:[^{}]|\{[^{}\/]+\})*\z/';

    private const string TEMPLATE = '/\{([^{}\/]+)\}/';

    /**
     * @param list<Server> $servers
     * @param array<string, PathItem> $paths path template => path item, in the order given
     * @param list<SecurityRequirement> $security what every operation asks for unless it sets its own
     * @param list<Tag> $tags
     *
     * @throws DocumentException when a path, its operations or the tags break a rule of OpenAPI 3.1
     */
    public function __construct(
        public Info $info,
        public array $servers = [],
        public array $paths = [],
        public Components $components = new Components(),
        public array $security = [],
        public array $tags = [],
    ) {
        self::checkPaths($paths);
        self::checkTags($tags);
    }

    public function withServer(Server $server): self
    {
        return new self(info: $this->info, servers: [...$this->servers, $server], paths: $this->paths, components: $this->components, security: $this->security, tags: $this->tags);
    }

    /**
     * The document with $tag listed, or unchanged when the same tag is.
     *
     * @throws DocumentException when another tag has the same name
     */
    public function withTag(Tag $tag): self
    {
        return in_array($tag, $this->tags)
            ? $this
            : new self(info: $this->info, servers: $this->servers, paths: $this->paths, components: $this->components, security: $this->security, tags: [...$this->tags, $tag]);
    }

    public function withSecurity(SecurityRequirement $requirement): self
    {
        return new self(info: $this->info, servers: $this->servers, paths: $this->paths, components: $this->components, security: [...$this->security, $requirement], tags: $this->tags);
    }

    /**
     * The document with $operation under $method on $path; the path is
     * added after the others the first time.
     *
     * @throws DocumentException when $path already has an operation for $method, or the operation breaks a rule of its path
     */
    public function withOperation(string $path, OperationMethod $method, Operation $operation): self
    {
        $item = $this->paths[$path] ?? new PathItem();

        if (isset($item->operations[$method->value])) {
            throw DuplicateOperationException::on($path, $method);
        }

        $paths = [...$this->paths, $path => $item->withOperation($method, $operation)];

        return new self(info: $this->info, servers: $this->servers, paths: $paths, components: $this->components, security: $this->security, tags: $this->tags);
    }

    /**
     * The document with $schema among its components, or unchanged when the same schema is.
     *
     * @throws DocumentException when $name is not a component name, or holds another schema
     */
    public function withSchema(string $name, Schema $schema): self
    {
        return $this->withComponents($this->components->withSchema($name, $schema));
    }

    /**
     * The document with $scheme among its components, or unchanged when the same scheme is.
     *
     * @throws DocumentException when $name is not a component name, or holds another scheme
     */
    public function withSecurityScheme(string $name, SecurityScheme $scheme): self
    {
        return $this->withComponents($this->components->withSecurityScheme($name, $scheme));
    }

    /** A new document checks every path again, which costs most where many routes name the same classes. */
    private function withComponents(Components $components): self
    {
        return $components === $this->components
            ? $this
            : new self(info: $this->info, servers: $this->servers, paths: $this->paths, components: $components, security: $this->security, tags: $this->tags);
    }

    /**
     * @param array<string, PathItem> $paths
     *
     * @throws DocumentException when a path breaks a rule of OpenAPI 3.1
     */
    private static function checkPaths(array $paths): void
    {
        $shapes = [];
        $operationIds = [];

        foreach ($paths as $path => $item) {
            $names = self::templateNames($path);
            $shape = (string) preg_replace(self::TEMPLATE, '{}', $path);

            if (isset($shapes[$shape])) {
                throw AmbiguousPathException::between($shapes[$shape], $path);
            }

            $shapes[$shape] = $path;

            foreach ($item->operations as $operation) {
                self::checkPathParameters(path: $path, names: $names, operation: $operation);
                $operationIds[] = $operation->operationId;
            }
        }

        $duplicate = self::firstDuplicate(array_filter($operationIds, static fn(?string $id): bool => $id !== null));

        if ($duplicate !== null) {
            throw DuplicateOperationIdException::named($duplicate);
        }
    }

    /**
     * @return list<string> the parameter names of the template, in order
     *
     * @throws DocumentException when $path is not a path template or names a parameter twice
     */
    private static function templateNames(string $path): array
    {
        preg_match_all(self::TEMPLATE, $path, $matches);
        $names = $matches[1];

        if (preg_match(self::PATH, $path) !== 1) {
            throw InvalidPathException::notATemplate($path);
        }

        $twice = self::firstDuplicate($names);

        if ($twice !== null) {
            throw InvalidPathException::parameterNamedTwice($path, $twice);
        }

        return $names;
    }

    /**
     * @param list<string> $names
     *
     * @throws DocumentException when the path parameters of $operation and the names of the template differ
     */
    private static function checkPathParameters(string $path, array $names, Operation $operation): void
    {
        $declared = array_map(
            static fn(Parameter $parameter): string => $parameter->name,
            array_filter($operation->parameters, static fn(Parameter $parameter): bool => $parameter->in === ParameterLocation::Path),
        );
        $undeclared = array_values(array_diff($names, $declared));

        if ($undeclared !== []) {
            throw PathParameterMismatchException::undeclared($path, $undeclared[0]);
        }

        $unnamed = array_values(array_diff($declared, $names));

        if ($unnamed !== []) {
            throw PathParameterMismatchException::notInTemplate($path, $unnamed[0]);
        }
    }

    /**
     * The first value that appears more than once, or null.
     *
     * @param array<array-key, string> $values
     */
    private static function firstDuplicate(array $values): ?string
    {
        $counts = array_count_values($values);
        $duplicate = array_find_key($counts, static fn(int $count): bool => $count > 1);

        return $duplicate === null ? null : (string) $duplicate;
    }

    /**
     * @param list<Tag> $tags
     *
     * @throws DocumentException when two tags share a name
     */
    private static function checkTags(array $tags): void
    {
        $duplicate = self::firstDuplicate(array_map(static fn(Tag $tag): string => $tag->name, $tags));

        if ($duplicate !== null) {
            throw ComponentConflictException::tagDefinedTwice($duplicate);
        }
    }
}
