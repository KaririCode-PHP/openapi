<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use Closure;
use KaririCode\OpenApi\Attribute as OA;

#[OA\Undocumented]
final class InternalController
{
    #[OA\Operation(summary: 'Never documented')]
    public function flush(): void {}

    /** A handler that this class only writes down: it is not one of its methods. */
    public static function anonymous(): Closure
    {
        return static fn(): null => null;
    }
}
