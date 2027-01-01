<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * One answer an operation gives: a description, which OpenAPI requires,
 * the body in each media type it may take, and the headers it carries.
 * An operation maps status codes to responses.
 *
 * Preconditions: the description is not empty; each content key is a
 * media type name (MediaType::check()); each header name is not empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $found = Response::json('The book', Schema::ref('Book'));
 * $deleted = new Response('Deleted');   // a 204: no body
 *
 * assert(array_keys($found->content) === ['application/json']);
 * assert($deleted->content === []);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Response Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#response-object
 *
 * @api
 */
final readonly class Response
{
    /**
     * @param array<string, MediaType> $content media type => its schema
     * @param array<array-key, Header> $headers header name => header
     *
     * @throws DocumentException when the description or a header name is empty, or a content key is not a media type
     */
    public function __construct(
        public string $description,
        public array $content = [],
        public array $headers = [],
    ) {
        Text::required(value: $description, object: 'Response', field: 'description');
        MediaType::check($content);

        foreach (array_keys($headers) as $name) {
            Text::required(value: (string) $name, object: 'Response', field: 'header name');
        }
    }

    /** A response whose body is application/json. */
    public static function json(string $description, Schema $schema): self
    {
        return new self($description, ['application/json' => new MediaType($schema)]);
    }
}
