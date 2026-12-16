<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Component(description: 'Where a book is in its life')]
enum BookStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
