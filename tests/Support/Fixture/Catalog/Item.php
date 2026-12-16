<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Catalog;

final readonly class Item
{
    public function __construct(
        public string $sku,
    ) {}
}
