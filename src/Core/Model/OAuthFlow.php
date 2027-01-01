<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;

/**
 * The endpoints and scopes of one OAuth 2.0 flow. Which URLs a flow needs
 * depends on the flow, so SecurityScheme::oauth2() checks them against the
 * flow they are given for.
 *
 * Preconditions: a URL that is given is not empty; scope names are not
 * empty; a scope's description may be empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\OAuthFlow;
 * use KaririCode\OpenApi\Core\Model\SecurityScheme;
 *
 * $flow = new OAuthFlow(
 *     authorizationUrl: 'https://auth.example.com/authorize',
 *     tokenUrl: 'https://auth.example.com/token',
 *     scopes: ['books:read' => 'Read the catalogue'],
 * );
 * $scheme = SecurityScheme::oauth2(['authorizationCode' => $flow]);
 *
 * assert($scheme->flows['authorizationCode']->scopes === ['books:read' => 'Read the catalogue']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, OAuth Flow Object; RFC 6749
 * §4 (grants); ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#oauth-flow-object
 *
 * @api
 */
final readonly class OAuthFlow
{
    /**
     * @param array<array-key, string> $scopes scope name => description
     *
     * @throws DocumentException when a given URL or a scope name is empty
     */
    public function __construct(
        public ?string $authorizationUrl = null,
        public ?string $tokenUrl = null,
        public ?string $refreshUrl = null,
        public array $scopes = [],
    ) {
        Text::optional(value: $authorizationUrl, object: 'OAuthFlow', field: 'authorizationUrl');
        Text::optional(value: $tokenUrl, object: 'OAuthFlow', field: 'tokenUrl');
        Text::optional(value: $refreshUrl, object: 'OAuthFlow', field: 'refreshUrl');

        foreach (array_keys($scopes) as $scope) {
            Text::required(value: (string) $scope, object: 'OAuthFlow', field: 'scope name');
        }
    }
}
