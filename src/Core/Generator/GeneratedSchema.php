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
 * ```php
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 *
 * final readonly class Book
 * {
 *     public function __construct(public int $id, public string $title) {}
 * }
 *
 * $book = new SchemaGenerator()->generate(Book::class);
 * $document = $book->into(new Document(new Info('Bookstore API', '1.0.0')))
 *     ->withOperation('/books', OperationMethod::Get, new Operation(
 *         responses: [200 => Response::json('Books', Schema::array($book->schema))],
 *     ));
 *
 * assert(isset($document->components->schemas['Book']));
 * ```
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
     * @param array<array-key, Schema> $components name => schema; PHP holds a name made of digits as an integer
     * @param array<array-key, string> $origins name => the PHP type it came from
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
            $document = $document->withSchema((string) $name, $schema);
        }

        return $document;
    }
}
