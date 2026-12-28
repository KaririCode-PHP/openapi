<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * Who answers for the API: a name, a URL and an e-mail address, each
 * optional, shown by documentation tools next to the title.
 *
 * Preconditions: a field that is given is not empty. The URL and the
 * address are written as given; OpenAPI expects a URL and an e-mail
 * address, and checking their syntax is the reader's job.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Contact;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 *
 * $info = new Info('Bookstore API', '1.0.0', contact: new Contact(name: 'API team', email: 'api@example.com'));
 * $json = new JsonWriter(pretty: false)->write(new Document($info));
 *
 * assert(str_contains($json, '"contact":{"name":"API team","email":"api@example.com"}'));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Contact Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#contact-object
 *
 * @api
 */
final readonly class Contact
{
    /**
     * @throws DocumentException when a given field is empty
     */
    public function __construct(
        public ?string $name = null,
        public ?string $url = null,
        public ?string $email = null,
    ) {
        Text::optional(value: $name, object: 'Contact', field: 'name');
        Text::optional(value: $url, object: 'Contact', field: 'url');
        Text::optional(value: $email, object: 'Contact', field: 'email');
    }
}
