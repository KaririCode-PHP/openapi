<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;

/**
 * Names and describes the component SchemaGenerator makes of a class or
 * an enum. Without it, the component takes the class's short name, so two
 * classes named Item in different namespaces need it to tell them apart
 * (OA_3842).
 *
 * Preconditions: $name, when given, matches ^[a-zA-Z0-9.\-_]+$ (OA_3801).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 *
 * #[OA\Component(name: 'OrderItem', description: 'One line of an order')]
 * final readonly class Item
 * {
 *     public function __construct(public string $sku = 'A-1') {}
 * }
 *
 * $item = new SchemaGenerator()->generate(Item::class);
 * assert(array_keys($item->components) === ['OrderItem']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Components Object; ADR-002.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#components-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Component
{
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
    ) {}
}
