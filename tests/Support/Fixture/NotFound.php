<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Component(name: '404')]
final class NotFound
{
    public string $title = '';
}
