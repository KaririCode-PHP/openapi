<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

/**
 * A PHP type that has no JSON Schema: a class that is not loaded, a type
 * JSON cannot carry (a closure, a resource, a pure enum, an intersection),
 * two classes that would share one component name, or `#[Property(items:)]`
 * on a property that is not an array. Thrown while SchemaGenerator reads
 * the types, before any document is written.
 *
 *     3840  a type that is neither built in nor a loaded class or enum
 *     3841  a type JSON cannot carry
 *     3842  two PHP types for one component name
 *     3843  items declared on a property that is not an array
 *
 * Preconditions: built only through the named constructors; messages name
 * PHP types and properties, the code's own identifiers.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new SchemaGenerator()->generate(Closure::class);
 *     // [OA_3841] Closure has no JSON Schema: a closure is code, not data.
 *
 * References: JSON Schema 2020-12 (validation vocabulary); kariricode/
 * exception ConfigurationException; ADR-002; ADR-006.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
final class SchemaException extends ConfigurationFailure implements OpenApiException
{
    private function __construct(OaCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function unknownType(string $type): self
    {
        return new self(OaCode::UnknownType, 'Type ' . self::quote($type) . ' is neither a PHP built-in type nor a loaded class or enum.');
    }

    public static function unsupportedType(string $type, string $reason): self
    {
        return new self(OaCode::UnsupportedType, self::quote($type) . " has no JSON Schema: {$reason}.");
    }

    public static function componentNameTaken(string $name, string $taken, string $type): self
    {
        return new self(OaCode::ComponentNameTaken, 'Component name ' . self::quote($name) . ' belongs to ' . self::quote($taken) . '; give ' . self::quote($type) . ' another one with #[Component(name: ...)].');
    }

    public static function itemsOnNonArray(string $property): self
    {
        return new self(OaCode::ItemsOnNonArray, 'Property ' . self::quote($property) . ' declares items but is not an array.');
    }
}
