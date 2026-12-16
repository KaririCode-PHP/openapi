<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;
use KaririCode\OpenApi\Enum\ScalarType;

/**
 * One response a route handler gives: its status, its description, and
 * the type of its body, a class or enum that SchemaGenerator reads, or a
 * scalar type. Repeat it for each status.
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
 *     #[OA\Response(200, 'The book', Book::class)]
 *     #[OA\Response(404, 'No such book')]
 *     #[OA\Response(200, 'A page of books', Book::class, list: true)]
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
