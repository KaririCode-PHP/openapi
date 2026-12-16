<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

final class WithUnknownItems
{
    /** @var list<mixed> */
    #[OA\Property(items: 'No\Such\Thing')]
    public array $things = [];
}
