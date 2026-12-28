<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidSecuritySchemeException ────────────────────────
// A security scheme out of its rules (code 3806).
// ─────────────────────────────────────────────────────────────────────

/**
 * A security scheme that OpenAPI does not allow: an API key in the path,
 * an OAuth 2.0 scheme without a flow, a flow key that is no OAuth flow, or
 * a flow without the URL it needs.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3806
 * (OaCode::InvalidSecurityScheme). Its private constructor fixes the code;
 * each named constructor states one rule. It implements DocumentException,
 * so a catch of that name takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value it was given (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\SecurityScheme;
 * use KaririCode\OpenApi\Enum\ParameterLocation;
 * use KaririCode\OpenApi\Exception\InvalidSecuritySchemeException;
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * try {
 *     SecurityScheme::apiKey('token', ParameterLocation::Path);
 * } catch (InvalidSecuritySchemeException $refused) {
 *     assert($refused->errorCode === OaCode::InvalidSecurityScheme);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Security Scheme Object and
 * OAuth Flow Object; KaririCode Specification 4.8.1 §8.4; ADR-006,
 * ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#security-scheme-object
 *
 * @api
 */
final class InvalidSecuritySchemeException extends ConfigurationFailure implements DocumentException
{
    /** The key of the OAuth flow at fault; empty for a rule of the scheme itself. */
    public private(set) string $flow = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidSecurityScheme, message: $message);
    }

    public static function apiKeyInPath(): self
    {
        return new self('Security scheme: an API key travels in a query parameter, a header or a cookie, not in the path.');
    }

    public static function withoutFlows(): self
    {
        return new self('Security scheme: an oauth2 scheme needs at least one flow.');
    }

    public static function unknownFlow(string $flow): self
    {
        $failure = new self('Security scheme: OAuth flow ' . self::quote($flow) . ' is not implicit, password, clientCredentials or authorizationCode.');
        $failure->flow = $flow;

        return $failure;
    }

    public static function flowWithoutAuthorizationUrl(string $flow): self
    {
        $failure = new self('Security scheme: the ' . $flow . ' flow needs an authorizationUrl.');
        $failure->flow = $flow;

        return $failure;
    }

    public static function flowWithoutTokenUrl(string $flow): self
    {
        $failure = new self('Security scheme: the ' . $flow . ' flow needs a tokenUrl.');
        $failure->flow = $flow;

        return $failure;
    }
}
