<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Component(name: 'Not a name')]
final class WithBadComponentName
{
    public int $id = 0;
}
