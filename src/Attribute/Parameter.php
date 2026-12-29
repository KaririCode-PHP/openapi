<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;

/**
 * A parameter a route handler reads outside the path: a query parameter,
 * a header or a cookie, with its type and description. Repeat it for each
 * parameter. The router already gives the path parameters; one declared
 * here with ParameterLocation::Path replaces the router's description of
 * the parameter of that name, to give it a description or a narrower type.
 *
 * Preconditions: $name is not empty; $type is a scalar type or the name of
 * a backed enum, whose values become the parameter's enum; a path
 * parameter is always required, whatever $required says.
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
 * use KaririCode\OpenApi\Enum\ParameterLocation;
 * use KaririCode\OpenApi\Enum\ScalarType;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class BookController
 * {
 *     #[OA\Parameter('page', type: ScalarType::Integer, description: 'Page number, from 1')]
 *     #[OA\Parameter('X-Request-Id', ParameterLocation::Header)]
 *     public function index(): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/books', [BookController::class, 'index']);
 * $document = new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * $parameters = $document->paths['/books']->operations['get']->parameters;
 * assert($parameters[0]->key() === 'query page');
 * assert($parameters[1]->key() === 'header X-Request-Id');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Parameter Object; ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#parameter-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE)]
final readonly class Parameter
{
    /**
     * @param string|ScalarType $type a scalar type or a backed enum's name
     */
    public function __construct(
        public string $name,
        public ParameterLocation $in = ParameterLocation::Query,
        public string|ScalarType $type = ScalarType::String,
        public bool $required = false,
        public ?string $description = null,
    ) {}
}
