<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidMethodException;

/**
 * The operations of one path, by method, with an optional summary and
 * description of the path. Each operation lists its own parameters, path
 * parameters included; parameters shared at the path level are not
 * modelled (README, Limits).
 *
 * Preconditions: each key is an OpenAPI method in lowercase, get to trace
 * (OA_3810); a text that is given is not empty.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\PathItem;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 *
 * $item = new PathItem(['get' => new Operation(summary: 'One book')], summary: 'One book');
 * $item = $item->withOperation(OperationMethod::Delete, new Operation(summary: 'Remove a book'));
 *
 * assert(array_keys($item->operations) === ['get', 'delete']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Path Item Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-item-object
 *
 * @api
 */
final readonly class PathItem
{
    /**
     * @param array<string, Operation> $operations method (get, post, ...) => operation
     *
     * @throws DocumentException when a key is not an OpenAPI method or a given text is empty
     */
    public function __construct(
        public array $operations = [],
        public ?string $summary = null,
        public ?string $description = null,
    ) {
        foreach (array_keys($operations) as $method) {
            if (OperationMethod::tryFrom($method) === null) {
                throw InvalidMethodException::named($method);
            }
        }

        Text::optional(value: $summary, object: 'PathItem', field: 'summary');
        Text::optional(value: $description, object: 'PathItem', field: 'description');
    }

    /** The path item with $operation under $method, in place of the one it had. */
    public function withOperation(OperationMethod $method, Operation $operation): self
    {
        return new self(operations: [...$this->operations, $method->value => $operation], summary: $this->summary, description: $this->description);
    }
}
