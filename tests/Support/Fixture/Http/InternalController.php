<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Undocumented]
final class InternalController
{
    #[OA\Operation(summary: 'Never documented')]
    public function flush(): void {}
}
