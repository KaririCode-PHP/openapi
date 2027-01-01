<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

abstract class Person
{
    public string $name = '';

    #[OA\Undocumented]
    public string $notes = '';
}
