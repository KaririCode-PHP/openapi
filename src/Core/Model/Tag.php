<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * A group of operations, such as Books or Orders, with a description that
 * documentation tools show above the group. Operations name their tags
 * by name; a tag the document lists gives the group its description and
 * its place in the order.
 *
 * Preconditions: the name is not empty; a description that is given is not
 * empty either.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Tag;
 * use KaririCode\OpenApi\Document;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withTag(new Tag('Books', 'The catalogue.'));
 *
 * assert($document->tags[0]->description === 'The catalogue.');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Tag Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#tag-object
 *
 * @api
 */
final readonly class Tag
{
    /**
     * @throws DocumentException when the name or a given description is empty
     */
    public function __construct(
        public string $name,
        public ?string $description = null,
    ) {
        Text::required(value: $name, object: 'Tag', field: 'name');
        Text::optional(value: $description, object: 'Tag', field: 'description');
    }
}
