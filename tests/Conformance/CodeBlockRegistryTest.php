<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\OpenApi\Exception\OaCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OaCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-006).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function oaCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(OaCode::class);

        self::assertSame('OA', $table->prefix);
        self::assertSame([3800, 3899], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/openapi |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/openapi');
        self::assertMatchesRegularExpression('/\A\| 3800–3899 \| OA \| kariricode\/openapi \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'an object of the model' => [3800, 3819],
            'the document as a whole' => [3820, 3839],
            'a schema from a PHP type' => [3840, 3859],
        ];

        foreach (OaCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
