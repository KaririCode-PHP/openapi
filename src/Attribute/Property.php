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
 *     #[OA\Property(description: 'ISBN-13', pattern: '^97[89][0-9]{10}$', examples: ['9780262033848'])]
 *     public string $isbn;
 *
 *     #[OA\Property(items: Author::class)]
 *     public array $authors;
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
