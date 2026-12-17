<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * A header a response carries, such as Location or RateLimit-Remaining:
 * its schema and an optional description. The name is the key the
 * response maps it under.
 *
 * Preconditions: a description that is given is not empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Response('Created', headers: ['Location' => new Header(Schema::string('uri'))]);
 *
 * References: OpenAPI Specification 3.1.2, Header Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#header-object
 *
 * @api
 */
final readonly class Header
{
    /**
     * @throws DocumentException when a given description is empty
     */
    public function __construct(
        public Schema $schema,
        public ?string $description = null,
        public bool $required = false,
        public bool $deprecated = false,
    ) {
        Text::optional(value: $description, object: 'Header', field: 'description');
    }
}
