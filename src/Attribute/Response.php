<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;
use KaririCode\OpenApi\Enum\ScalarType;

/**
 * One response a route handler gives: its status, its description, and
 * the type of its body, a class or enum that SchemaGenerator reads, or a
 * scalar type. Repeat it for each status, and for each media type of one
 * status, with the same description: they become one response.
 *
 * Preconditions: $status is a status code from 100 to 599, a range such as
 * '2XX', or 'default'; $description is not empty; $type is null for a
 * response without a body; $list makes the body a JSON array of $type.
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
 * use KaririCode\OpenApi\Enum\ScalarType;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class BookController
 * {
 *     #[OA\Response(200, 'The title', ScalarType::String)]
 *     #[OA\Response(404, 'No such book')]
 *     public function title(int $id): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/books/{id:int}/title', [BookController::class, 'title']);
 * $document = new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * $responses = $document->paths['/books/{id}/title']->operations['get']->responses;
 * assert(array_keys($responses) === [200, 404]);
 * assert($responses[404]->content === []);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Response Object; ADR-002;
 * ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#response-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE)]
final readonly class Response
{
    /**
     * @param string|ScalarType|null $type a class or enum name, a scalar type, or null for no body
     */
    public function __construct(
        public int|string $status,
        public string $description,
        public string|ScalarType|null $type = null,
        public bool $list = false,
        public string $contentType = 'application/json',
    ) {}
}
