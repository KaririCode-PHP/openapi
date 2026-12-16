<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Orders;

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Tests\Support\Fixture\Catalog\Item as CatalogItem;

final readonly class Order
{
    /**
     * @param list<Item> $lines
     */
    public function __construct(
        #[OA\Property(items: Item::class)]
        public array $lines,
        public CatalogItem $featured,
    ) {}
}
