<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Generator;

use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Exception\DocumentException;

/**
 * What SchemaGenerator made of a PHP type: the schema to use where the
 * type appears, a reference for a class or an enum, and the components
 * that reference and the ones inside it need, with the PHP type each came
 * from.
 *
 * Preconditions: built by SchemaGenerator; $components holds every
 * component $schema refers to, directly or not.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $book = new SchemaGenerator()->generate(Book::class);
 *     $document = $book->into($document)
 *         ->withOperation('/books', OperationMethod::Get, new Operation(
 *             responses: [200 => Response::json('Books', Schema::array($book->schema))],
 *         ));
 *
 * References: OpenAPI Specification 3.1.2, Components Object; ADR-002.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#components-object
 *
 * @api
 */
final readonly class GeneratedSchema
{
    /**
     * @param array<string, Schema> $components name => schema
     * @param array<string, string> $origins name => the PHP type it came from
     */
    public function __construct(
        public Schema $schema,
        public array $components,
        public array $origins,
    ) {}

    /**
     * $document with these components among its own.
     *
     * @throws DocumentException when the document holds another schema under one of these names
     */
    public function into(Document $document): Document
    {
        foreach ($this->components as $name => $schema) {
            $document = $document->withSchema($name, $schema);
        }

        return $document;
    }
}
