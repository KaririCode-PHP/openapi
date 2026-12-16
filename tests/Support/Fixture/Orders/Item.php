<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Orders;

final readonly class Item
{
    public function __construct(
        public int $quantity,
    ) {}
}
