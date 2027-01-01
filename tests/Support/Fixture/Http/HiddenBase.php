<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Undocumented]
abstract class HiddenBase
{
    public function flush(): void {}
}
