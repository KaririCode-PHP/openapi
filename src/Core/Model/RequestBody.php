<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\EmptyTextException;

/**
 * The body an operation accepts: one schema per media type, whether the
 * body is required, and a description.
 *
 * Preconditions: the content holds at least one media type, each key a
 * media type name (MediaType::check()); a description that is given is not
 * empty. OpenAPI's default for $required is false; json() sets it to true,
 * the common case for a JSON body.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\MediaType;
 * use KaririCode\OpenApi\Core\Model\RequestBody;
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $body = RequestBody::json(Schema::ref('NewBook'), 'The book to add.');
 * $csv = new RequestBody(['text/csv' => new MediaType(Schema::string())], 'Books, one per line.');
 *
 * assert(array_keys($body->content) === ['application/json']);
 * assert(array_keys($csv->content) === ['text/csv']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Request Body Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#request-body-object
 *
 * @api
 */
final readonly class RequestBody
{
    /**
     * @param array<string, MediaType> $content media type => its schema
     *
     * @throws DocumentException when the content is empty, a key is not a media type, or a given description is empty
     */
    public function __construct(
        public array $content,
        public ?string $description = null,
        public bool $required = false,
    ) {
        if ($content === []) {
            throw EmptyTextException::in('RequestBody', 'content');
        }

        MediaType::check($content);
        Text::optional(value: $description, object: 'RequestBody', field: 'description');
    }

    /** A required application/json body. */
    public static function json(Schema $schema, ?string $description = null): self
    {
        return new self(content: ['application/json' => new MediaType($schema)], description: $description, required: true);
    }
}
