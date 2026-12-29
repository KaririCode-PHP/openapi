<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidSecuritySchemeException;

/**
 * How a client proves who it is: an API key in a header, query parameter
 * or cookie; HTTP authentication such as Basic or a bearer token; mutual
 * TLS; OAuth 2.0 flows; or OpenID Connect discovery. The document defines
 * schemes under a name in its components, and security requirements name
 * them.
 *
 * Built only by the named constructors, one per type, each of which sets
 * the fields its type uses and leaves the others null.
 *
 * Preconditions: an API key has a name and does not travel in the path;
 * an HTTP scheme names its scheme; an OAuth 2.0 scheme has at least one
 * flow, each keyed implicit, password, clientCredentials or
 * authorizationCode and carrying the URLs that flow needs; an OpenID
 * Connect scheme has its discovery URL. A broken scheme fails with OA_3806.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\SecurityScheme;
 * use KaririCode\OpenApi\Enum\ParameterLocation;
 *
 * $bearer = SecurityScheme::bearer('JWT');
 * $key = SecurityScheme::apiKey('X-API-Key', ParameterLocation::Header);
 *
 * assert($bearer->type === 'http' && $bearer->scheme === 'bearer');
 * assert($key->type === 'apiKey' && $key->in === ParameterLocation::Header);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Security Scheme Object and
 * OAuth Flows Object; RFC 9110 §11 (HTTP authentication); RFC 6750 (bearer
 * tokens); ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#security-scheme-object
 *
 * @api
 */
final readonly class SecurityScheme
{
    /**
     * @param 'apiKey'|'http'|'mutualTLS'|'oauth2'|'openIdConnect' $type
     * @param array<string, OAuthFlow> $flows flow name => flow
     */
    private function __construct(
        public string $type,
        public ?string $description = null,
        public ?string $name = null,
        public ?ParameterLocation $in = null,
        public ?string $scheme = null,
        public ?string $bearerFormat = null,
        public array $flows = [],
        public ?string $openIdConnectUrl = null,
    ) {
        Text::optional(value: $description, object: 'SecurityScheme', field: 'description');
    }

    /**
     * @throws DocumentException when the name is empty or the key would travel in the path
     */
    public static function apiKey(string $name, ParameterLocation $in, ?string $description = null): self
    {
        Text::required(value: $name, object: 'SecurityScheme', field: 'name');

        if ($in === ParameterLocation::Path) {
            throw InvalidSecuritySchemeException::apiKeyInPath();
        }

        return new self(type: 'apiKey', description: $description, name: $name, in: $in);
    }

    /**
     * HTTP authentication with a scheme of the IANA registry, such as basic
     * or bearer; $bearerFormat hints at the token's format, such as JWT.
     *
     * @throws DocumentException when the scheme or a given format is empty
     */
    public static function http(string $scheme, ?string $bearerFormat = null, ?string $description = null): self
    {
        Text::required(value: $scheme, object: 'SecurityScheme', field: 'scheme');
        Text::optional(value: $bearerFormat, object: 'SecurityScheme', field: 'bearerFormat');

        return new self(type: 'http', description: $description, scheme: $scheme, bearerFormat: $bearerFormat);
    }

    /** HTTP authentication with a bearer token (RFC 6750). */
    public static function bearer(?string $format = null, ?string $description = null): self
    {
        return self::http(scheme: 'bearer', bearerFormat: $format, description: $description);
    }

    public static function mutualTls(?string $description = null): self
    {
        return new self('mutualTLS', $description);
    }

    /**
     * @param array<string, OAuthFlow> $flows keyed implicit, password, clientCredentials or authorizationCode
     *
     * @throws DocumentException when there is no flow, a key is not a flow, or a flow lacks a URL it needs
     */
    public static function oauth2(array $flows, ?string $description = null): self
    {
        if ($flows === []) {
            throw InvalidSecuritySchemeException::withoutFlows();
        }

        foreach ($flows as $kind => $flow) {
            self::checkFlow($kind, $flow);
        }

        return new self(type: 'oauth2', description: $description, flows: $flows);
    }

    /**
     * @throws DocumentException when the discovery URL is empty
     */
    public static function openIdConnect(string $url, ?string $description = null): self
    {
        Text::required(value: $url, object: 'SecurityScheme', field: 'openIdConnectUrl');

        return new self(type: 'openIdConnect', description: $description, openIdConnectUrl: $url);
    }

    /**
     * @throws DocumentException when $kind is not a flow or the flow lacks a URL it needs
     */
    private static function checkFlow(string $kind, OAuthFlow $flow): void
    {
        [$authorization, $token] = match ($kind) {
            'implicit' => [true, false],
            'password', 'clientCredentials' => [false, true],
            'authorizationCode' => [true, true],
            default => throw InvalidSecuritySchemeException::unknownFlow($kind),
        };

        if ($authorization && $flow->authorizationUrl === null) {
            throw InvalidSecuritySchemeException::flowWithoutAuthorizationUrl($kind);
        }

        if ($token && $flow->tokenUrl === null) {
            throw InvalidSecuritySchemeException::flowWithoutTokenUrl($kind);
        }
    }
}
