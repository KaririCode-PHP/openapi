<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * What the document describes: the API's title and the version of the
 * document, with an optional summary, description, terms of service,
 * contact and license. The version is the API's own, not the OpenAPI
 * version, which Document fixes.
 *
 * Preconditions: title and version are not empty; a text that is given is
 * not empty either.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 *
 * $info = new Info('Bookstore API', '2.1.0', summary: 'Books, authors and orders.');
 * $json = new JsonWriter(pretty: false)->write(new Document($info));
 *
 * assert(str_contains($json, '"version":"2.1.0"'));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Info Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#info-object
 *
 * @api
 */
final readonly class Info
{
    /**
     * @throws DocumentException when the title, the version or a given text is empty
     */
    public function __construct(
        public string $title,
        public string $version,
        public ?string $summary = null,
        public ?string $description = null,
        public ?string $termsOfService = null,
        public ?Contact $contact = null,
        public ?License $license = null,
    ) {
        Text::required(value: $title, object: 'Info', field: 'title');
        Text::required(value: $version, object: 'Info', field: 'version');
        Text::optional(value: $summary, object: 'Info', field: 'summary');
        Text::optional(value: $description, object: 'Info', field: 'description');
        Text::optional(value: $termsOfService, object: 'Info', field: 'termsOfService');
    }
}
