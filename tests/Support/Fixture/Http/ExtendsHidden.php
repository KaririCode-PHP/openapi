<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

/** Extends a controller that is #[Undocumented] as a whole. */
class ExtendsHidden extends HiddenBase
{
    public function own(): void {}
}
