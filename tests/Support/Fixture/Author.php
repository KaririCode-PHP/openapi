<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

final readonly class Author
{
    public function __construct(
        public string $name,
        public ?Author $mentor = null,
    ) {}
}
