<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;

/** A controller with one #[Undocumented] method, which a class that extends it writes again. */
abstract class HidesMethods implements Probe
{
    #[OA\Undocumented]
    public function health(): void {}

    public function show(): void {}
}
