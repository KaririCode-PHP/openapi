<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;
use KaririCode\OpenApi\Enum\ScalarType;

/**
 * Refines what SchemaGenerator reads from a public property: the JSON
 * name, a description, a format, examples, bounds, a pattern, the type of
 * an array's items, and deprecation. The PHP type still gives the type
 * and nullability; the attribute adds what a type cannot say.
 *
 * Preconditions: $items names a class, an enum or a scalar type, and only
 * an array property takes it (OA_3843); bounds and lengths follow the
 * rules of Schema (OA_3807); $examples hold JSON values (OA_3808).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\ScalarType;
 *
 * final class Book
 * {
 *     #[OA\Property(description: 'ISBN-13', pattern: '^97[89][0-9]{10}$')]
 *     public string $isbn;
 *
 *     #[OA\Property(items: ScalarType::String)]
 *     public array $authors;
 * }
 *
 * $document = new SchemaGenerator()->generate(Book::class)->into(new Document(new Info('Bookstore API', '1.0.0')));
 * $json = new JsonWriter(pretty: false)->write($document);
 * assert(str_contains($json, '"description":"ISBN-13"'));
 * assert(str_contains($json, '"items":{"type":"string"}'));
 * ```
 *
 * References: JSON Schema 2020-12 validation §6; ADR-002.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Property
{
    /**
     * @param string|ScalarType|null $items a class or enum name, or a scalar type, for the items of an array
     * @param list<mixed> $examples
     */
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $format = null,
        public string|ScalarType|null $items = null,
        public int|float|null $minimum = null,
        public int|float|null $maximum = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?string $pattern = null,
        public array $examples = [],
        public bool $deprecated = false,
    ) {}
}
