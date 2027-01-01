<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

final class OverridesHidden extends HidesMethods
{
    #[\Override]
    public function health(): void {}

    #[\Override]
    public function probe(): void {}

    #[\Override]
    public function show(): void {}
}
