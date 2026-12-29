<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Enum;

use KaririCode\OpenApi\Core\Model\Schema;

/**
 * The JSON scalar types an attribute can name where it would otherwise
 * name a class: the body of a response that is a plain string, a query
 * parameter that is an integer, the items of an array of strings. Backed
 * by the JSON Schema type name.
 *
 * Preconditions: none.
 *
 * Thread-safety: enum cases are immutable.
 *
 * Side effects: none; schema() builds a new Schema.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Enum\ScalarType;
 *
 * $schema = ScalarType::Integer->schema();
 *
 * assert($schema->keywords['type'] === ['integer']);
 * ```
 *
 * References: JSON Schema 2020-12 validation §6.1.1 (type); ADR-002.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation#name-type
 *
 * @api
 */
enum ScalarType: string
{
    case String = 'string';
    case Integer = 'integer';
    case Number = 'number';
    case Boolean = 'boolean';

    public function schema(): Schema
    {
        return match ($this) {
            self::String => Schema::string(),
            self::Integer => Schema::integer(),
            self::Number => Schema::number(),
            self::Boolean => Schema::boolean(),
        };
    }
}
