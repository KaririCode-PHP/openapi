<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;
use KaririCode\OpenApi\Enum\ScalarType;

/**
 * The body a route handler accepts: the type of its content, a class or
 * enum that SchemaGenerator reads, or a scalar type; its media type;
 * whether it is required; and a description.
 *
 * Preconditions: $contentType is a media type name; $list makes the body a
 * JSON array of $type. Unlike OpenAPI, whose default is an optional body,
 * the attribute's default is a required one, the common case of an
 * operation that declares a body.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     #[OA\RequestBody(NewBook::class, description: 'The book to add')]
 *     public function store(NewBook $book): Book
 *
 * References: OpenAPI Specification 3.1.2, Request Body Object; ADR-002;
 * ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#request-body-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
final readonly class RequestBody
{
    /**
     * @param string|ScalarType $type a class or enum name, or a scalar type
     */
    public function __construct(
        public string|ScalarType $type,
        public bool $list = false,
        public string $contentType = 'application/json',
        public bool $required = true,
        public ?string $description = null,
    ) {}
}
