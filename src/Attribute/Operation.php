<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;

/**
 * Describes the operation a route handler serves: its summary,
 * description, operationId, tags, whether it is deprecated, and the
 * security schemes it asks for. RouteDescriber reads it from the
 * controller method, the invokable class or the closure a route points
 * at. Without it, the operation still gets the route's path, parameters
 * and name.
 *
 * Preconditions: $operationId, when given, replaces the route's name as
 * the base of the operationId (ADR-003). $security names security schemes
 * of the document: null keeps the document's requirements, [] makes the
 * operation public, ['bearer'] asks for that scheme alone.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class BookController
 * {
 *     #[OA\Operation(summary: 'One book', tags: ['Books'])]
 *     public function show(int $id): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/books/{id:int}', [BookController::class, 'show']);
 * $document = new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * $operation = $document->paths['/books/{id}']->operations['get'];
 * assert($operation->summary === 'One book');
 * assert($operation->tags === ['Books']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Operation Object; ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#operation-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final readonly class Operation
{
    /**
     * @param list<string> $tags
     * @param list<string>|null $security names of security schemes, each a requirement of its own
     */
    public function __construct(
        public ?string $summary = null,
        public ?string $description = null,
        public ?string $operationId = null,
        public array $tags = [],
        public bool $deprecated = false,
        public ?array $security = null,
    ) {}
}
