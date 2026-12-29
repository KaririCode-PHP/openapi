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
 * ```php
 * use KaririCode\OpenApi\Core\Model\Header;
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $created = new Response('Order created', headers: [
 *     'Location' => new Header(Schema::string('uri'), 'Where the new order is'),
 * ]);
 *
 * assert($created->headers['Location']->description === 'Where the new order is');
 * ```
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
