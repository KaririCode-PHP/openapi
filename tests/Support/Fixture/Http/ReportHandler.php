<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;

final class ReportHandler
{
    #[OA\Operation(summary: 'The daily report')]
    #[OA\Response(200, 'The report', 'string', contentType: 'text/plain')]
    public function __invoke(): void {}

    #[OA\Operation(summary: 'By name')]
    public function byName(): void {}
}
