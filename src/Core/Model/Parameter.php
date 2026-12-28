<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidParameterException;

/**
 * A value an operation reads from the request outside its body: a
 * segment of the path, a query parameter, a header or a cookie, with its
 * schema. A name and a location identify it within an operation.
 *
 * Preconditions: the name is not empty; a path parameter is required, as
 * OpenAPI demands (OA_3805); a description that is given is not empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $id = Parameter::path('id', Schema::integer()->withMinimum(1));
 * $page = Parameter::query('page', Schema::integer()->withDefault(1), 'Page number, from 1.');
 *
 * assert($id->required);
 * assert($page->key() === 'query page');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Parameter Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#parameter-object
 *
 * @api
 */
final readonly class Parameter
{
    /**
     * @throws DocumentException when the name or a given description is empty, or a path parameter is not required
     */
    public function __construct(
        public string $name,
        public ParameterLocation $in,
        public Schema $schema,
        public bool $required = false,
        public ?string $description = null,
        public bool $deprecated = false,
    ) {
        Text::required(value: $name, object: 'Parameter', field: 'name');
        Text::optional(value: $description, object: 'Parameter', field: 'description');

        if ($in === ParameterLocation::Path && !$required) {
            throw InvalidParameterException::pathParameterNotRequired($name);
        }
    }

    /** A segment of the path, written {name} in the path template; always required. */
    public static function path(string $name, Schema $schema, ?string $description = null): self
    {
        return new self(name: $name, in: ParameterLocation::Path, schema: $schema, required: true, description: $description);
    }

    public static function query(string $name, Schema $schema, ?string $description = null, bool $required = false): self
    {
        return new self(name: $name, in: ParameterLocation::Query, schema: $schema, required: $required, description: $description);
    }

    public static function header(string $name, Schema $schema, ?string $description = null, bool $required = false): self
    {
        return new self(name: $name, in: ParameterLocation::Header, schema: $schema, required: $required, description: $description);
    }

    public static function cookie(string $name, Schema $schema, ?string $description = null, bool $required = false): self
    {
        return new self(name: $name, in: ParameterLocation::Cookie, schema: $schema, required: $required, description: $description);
    }

    /** The key that makes a parameter unique within an operation: location and name. */
    public function key(): string
    {
        return $this->in->value . ' ' . $this->name;
    }
}
