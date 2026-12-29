<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidLicenseException;

/**
 * The license the API is offered under: a name, and either an SPDX
 * identifier or a URL to the license text.
 *
 * Preconditions: the name is not empty; identifier and URL are not both
 * given, which OpenAPI 3.1 forbids (OA_3809).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\License;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 *
 * $info = new Info('Bookstore API', '1.0.0', license: new License('MIT', identifier: 'MIT'));
 * $json = new JsonWriter(pretty: false)->write(new Document($info));
 *
 * assert(str_contains($json, '"license":{"name":"MIT","identifier":"MIT"}'));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, License Object; SPDX License
 * List; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#license-object
 *
 * @api
 */
final readonly class License
{
    /**
     * @throws DocumentException when the name or a given field is empty, or both identifier and url are given
     */
    public function __construct(
        public string $name,
        public ?string $identifier = null,
        public ?string $url = null,
    ) {
        Text::required(value: $name, object: 'License', field: 'name');
        Text::optional(value: $identifier, object: 'License', field: 'identifier');
        Text::optional(value: $url, object: 'License', field: 'url');

        if ($identifier !== null && $url !== null) {
            throw InvalidLicenseException::identifierAndUrl();
        }
    }
}
