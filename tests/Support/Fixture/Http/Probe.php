<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;

interface Probe
{
    #[OA\Undocumented]
    public function probe(): void;
}
