<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * One way to be allowed to call an operation: the security schemes a
 * request satisfies together, each with the scopes it needs. A list of
 * requirements means any one of them; an empty requirement means the call
 * may also be made without credentials.
 *
 * Preconditions: each name is not empty and names a security scheme the
 * document defines when it is written (OA_3827); scopes are a list of
 * non-empty strings, empty for schemes that have none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\OAuthFlow;
 * use KaririCode\OpenApi\Core\Model\SecurityRequirement;
 * use KaririCode\OpenApi\Core\Model\SecurityScheme;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withSecurityScheme('oauth', SecurityScheme::oauth2([
 *         'clientCredentials' => new OAuthFlow(tokenUrl: 'https://auth.example.com/token'),
 *     ]))
 *     ->withSecurity(new SecurityRequirement(['oauth' => ['books:read']]));
 *
 * assert(str_contains(new JsonWriter(pretty: false)->write($document), '"security":[{"oauth":["books:read"]}]'));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Security Requirement Object;
 * ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#security-requirement-object
 *
 * @api
 */
final readonly class SecurityRequirement
{
    /**
     * @param array<array-key, list<string>> $schemes scheme name => scopes
     *
     * @throws DocumentException when a scheme name or a scope is empty
     */
    public function __construct(
        public array $schemes = [],
    ) {
        foreach ($schemes as $name => $scopes) {
            Text::required(value: (string) $name, object: 'SecurityRequirement', field: 'scheme name');

            foreach ($scopes as $scope) {
                Text::required(value: $scope, object: 'SecurityRequirement', field: 'scope');
            }
        }
    }
}
