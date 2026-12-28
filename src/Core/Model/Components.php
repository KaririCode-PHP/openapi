<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidComponentNameException;

/**
 * The named definitions the rest of the document refers to: schemas,
 * which Schema::ref() points at, and security schemes, which security
 * requirements name.
 *
 * Preconditions: every name matches ^[a-zA-Z0-9.\-_]+$ (OA_3801). A name
 * holds one definition: adding a different one under a taken name fails
 * (OA_3825), and adding the same one again changes nothing, so two routes
 * that answer with the same class share its schema.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Components;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Core\Model\SecurityScheme;
 *
 * $components = new Components()
 *     ->withSchema('Book', Schema::object(['id' => Schema::integer()], required: ['id']))
 *     ->withSecurityScheme('bearer', SecurityScheme::bearer('JWT'));
 *
 * assert(array_keys($components->schemas) === ['Book']);
 * assert(array_keys($components->securitySchemes) === ['bearer']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Components Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#components-object
 *
 * @api
 */
final readonly class Components
{
    private const string NAME = '/\A[a-zA-Z0-9.\-_]+\z/';

    /**
     * @param array<string, Schema> $schemas name => schema
     * @param array<string, SecurityScheme> $securitySchemes name => scheme
     *
     * @throws DocumentException when a name is not a component name
     */
    public function __construct(
        public array $schemas = [],
        public array $securitySchemes = [],
    ) {
        foreach ([...array_keys($schemas), ...array_keys($securitySchemes)] as $name) {
            if (preg_match(self::NAME, $name) !== 1) {
                throw InvalidComponentNameException::named($name);
            }
        }
    }

    /**
     * @throws DocumentException when $name is not a component name, or holds another schema
     */
    public function withSchema(string $name, Schema $schema): self
    {
        if (!isset($this->schemas[$name])) {
            return new self([...$this->schemas, $name => $schema], $this->securitySchemes);
        }

        return $this->schemas[$name] == $schema ? $this : throw ComponentConflictException::schemaDefinedTwice($name);
    }

    /**
     * @throws DocumentException when $name is not a component name, or holds another scheme
     */
    public function withSecurityScheme(string $name, SecurityScheme $scheme): self
    {
        if (!isset($this->securitySchemes[$name])) {
            return new self($this->schemas, [...$this->securitySchemes, $name => $scheme]);
        }

        return $this->securitySchemes[$name] == $scheme ? $this : throw ComponentConflictException::securitySchemeDefinedTwice($name);
    }
}
