<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use JsonException;
use KaririCode\Exception\ConfigurationException as ConfigurationFailure;
use Throwable;

/**
 * An OpenAPI document that OpenAPI 3.1 does not allow: an object of the
 * model built with a value the specification forbids, two operations that
 * clash, a reference to a component that does not exist. Thrown while the
 * document is built or written, so a broken description never reaches a
 * reader.
 *
 *     3800–3810  an object of the model: an empty required text, a name,
 *                a path, a status code, a media type, a parameter, a
 *                security scheme, a schema keyword, a JSON value, a
 *                license, a method
 *     3820–3828  the document: duplicate operations, operationIds and
 *                parameters, ambiguous paths, path parameters that do not
 *                match the template, components defined twice, references
 *                and security schemes that resolve to nothing, JSON that
 *                cannot be written
 *
 * Preconditions: built only through the named constructors. Messages name
 * the field or the identifier at fault (a path, a component name), never
 * a value a request carried (Specification E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Info('', '1.0.0');
 *     // [OA_3800] Info needs a non-empty title.
 *
 * References: OpenAPI Specification 3.1.2 §4; kariricode/exception
 * ConfigurationException (the contract's Configuration family);
 * ADR-001; ADR-006.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html
 *
 * @api
 */
final class DocumentException extends ConfigurationFailure implements OpenApiException
{
    private function __construct(OaCode $code, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $code, message: $message, previous: $previous);
    }

    public static function emptyText(string $object, string $field): self
    {
        return new self(OaCode::EmptyText, "{$object} needs a non-empty {$field}.");
    }

    public static function invalidComponentName(string $name): self
    {
        return new self(OaCode::InvalidComponentName, 'Component name ' . self::quote($name) . ' must match ^[a-zA-Z0-9.\-_]+$.');
    }

    public static function invalidPath(string $path): self
    {
        return new self(OaCode::InvalidPath, 'Path ' . self::quote($path) . ' must start with "/" and write each parameter as {name}, with no other "{" or "}".');
    }

    public static function invalidStatusCode(string $key): self
    {
        return new self(OaCode::InvalidStatusCode, 'Response key ' . self::quote($key) . ' must be a status code from 100 to 599, a range from 1XX to 5XX, or default.');
    }

    public static function invalidMediaType(string $mediaType): self
    {
        return new self(OaCode::InvalidMediaType, 'Media type ' . self::quote($mediaType) . ' must read type/subtype, such as application/json.');
    }

    public static function pathParameterNotRequired(string $name): self
    {
        return new self(OaCode::InvalidParameter, 'Path parameter ' . self::quote($name) . ' must be required: a path template always fills it.');
    }

    public static function invalidSecurityScheme(string $rule): self
    {
        return new self(OaCode::InvalidSecurityScheme, 'Security scheme: ' . $rule);
    }

    public static function invalidSchema(string $keyword, string $rule): self
    {
        return new self(OaCode::InvalidSchema, "Schema keyword {$keyword} {$rule}");
    }

    public static function invalidJsonValue(string $where): self
    {
        return new self(OaCode::InvalidJsonValue, "{$where} holds a value JSON cannot carry: only null, booleans, finite numbers, strings and arrays of them.");
    }

    public static function invalidLicense(): self
    {
        return new self(OaCode::InvalidLicense, 'A license sets an SPDX identifier or a URL, not both.');
    }

    public static function invalidMethod(string $method): self
    {
        return new self(OaCode::InvalidMethod, 'Operation key ' . self::quote($method) . ' is not an OpenAPI method: get, put, post, delete, options, head, patch or trace.');
    }

    public static function duplicateOperation(string $path, string $method): self
    {
        return new self(OaCode::DuplicateOperation, 'Path ' . self::quote($path) . " already has a {$method} operation.");
    }

    public static function duplicateOperationId(string $operationId): self
    {
        return new self(OaCode::DuplicateOperationId, 'operationId ' . self::quote($operationId) . ' is used by two operations; it must be unique in the document.');
    }

    public static function ambiguousPath(string $path, string $other): self
    {
        return new self(OaCode::AmbiguousPath, 'Paths ' . self::quote($path) . ' and ' . self::quote($other) . ' differ only in parameter names, so OpenAPI reads them as one path.');
    }

    public static function pathParameterMismatch(string $path, string $name): self
    {
        return new self(OaCode::PathParameterMismatch, 'Path ' . self::quote($path) . ': parameter ' . self::quote($name) . ' must appear both in the template and as a path parameter of every operation.');
    }

    public static function duplicateParameter(string $name, string $location): self
    {
        return new self(OaCode::DuplicateParameter, 'Parameter ' . self::quote($name) . " in {$location} is listed twice.");
    }

    public static function componentConflict(string $kind, string $name): self
    {
        return new self(OaCode::ComponentConflict, ucfirst($kind) . ' ' . self::quote($name) . ' is defined twice; a name holds one definition.');
    }

    public static function unresolvedReference(string $name): self
    {
        return new self(OaCode::UnresolvedReference, 'Schema reference ' . self::quote($name) . ' names no schema in components.');
    }

    public static function unknownSecurityScheme(string $name): self
    {
        return new self(OaCode::UnknownSecurityScheme, 'Security requirement ' . self::quote($name) . ' names no security scheme in components.');
    }

    public static function unencodable(JsonException $previous): self
    {
        return new self(code: OaCode::Unencodable, message: 'The document cannot be written as JSON: ' . $previous->getMessage() . '.', previous: $previous);
    }
}
