<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * A base URL the paths of the document are relative to, such as
 * https://api.example.com/v2, with an optional description. A relative URL
 * is relative to where the document is served.
 *
 * Preconditions: the URL is not empty; a description that is given is not
 * empty either. Server variables are not modelled (README, Limits).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Server;
 * use KaririCode\OpenApi\Document;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withServer(new Server('https://api.example.com/v2', 'Production'));
 *
 * assert($document->servers[0]->url === 'https://api.example.com/v2');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Server Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#server-object
 *
 * @api
 */
final readonly class Server
{
    /**
     * @throws DocumentException when the URL or a given description is empty
     */
    public function __construct(
        public string $url,
        public ?string $description = null,
    ) {
        Text::required(value: $url, object: 'Server', field: 'url');
        Text::optional(value: $description, object: 'Server', field: 'description');
    }
}
