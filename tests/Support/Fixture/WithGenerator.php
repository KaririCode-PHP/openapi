<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use Generator;

final class WithGenerator
{
    /** @var Generator<int, int> */
    public Generator $values;
}
