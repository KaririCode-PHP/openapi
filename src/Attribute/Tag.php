<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;

/**
 * A tag for every operation a controller class serves, so a controller of
 * books puts its routes in the Books group without repeating the tag on
 * each method. Repeat it for more than one tag; an #[Operation] adds its
 * own tags after these.
 *
 * Preconditions: $name is not empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     #[OA\Tag('Books')]
 *     final class BookController
 *
 * References: OpenAPI Specification 3.1.2, Operation Object (tags);
 * ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#operation-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Tag
{
    public function __construct(
        public string $name,
    ) {}
}
