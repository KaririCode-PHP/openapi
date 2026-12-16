<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use Countable;
use Traversable;

final class WithIntersection
{
    /** @var Countable&Traversable<int, int> */
    public Countable&Traversable $values;
}
