<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

final class WithItemsOnString
{
    #[OA\Property(items: Author::class)]
    public string $name = '';
}
