<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Enum;

use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(OperationMethod::class)]
#[CoversClass(ScalarType::class)]
final class EnumsTest extends TestCase
{
    #[Test]
    public function theMethodsAreTheFieldsOfAPathItemInTheirOrder(): void
    {
        self::assertSame(
            ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'],
            array_map(static fn(OperationMethod $method): string => $method->value, OperationMethod::cases()),
        );
    }

    #[Test]
    public function anHttpMethodNameIsReadInAnyCase(): void
    {
        self::assertSame(OperationMethod::Get, OperationMethod::tryFromHttp('GET'));
        self::assertSame(OperationMethod::Patch, OperationMethod::tryFromHttp('Patch'));
        self::assertNull(OperationMethod::tryFromHttp('UNARY'));
        self::assertNull(OperationMethod::tryFromHttp('QUERY'));
    }

    #[Test]
    public function theLocationsAreTheValuesOfIn(): void
    {
        self::assertSame(['path', 'query', 'header', 'cookie'], array_map(static fn(ParameterLocation $in): string => $in->value, ParameterLocation::cases()));
    }

    #[Test]
    public function aScalarTypeGivesItsSchema(): void
    {
        self::assertEquals(Schema::string(), ScalarType::String->schema());
        self::assertEquals(Schema::integer(), ScalarType::Integer->schema());
        self::assertEquals(Schema::number(), ScalarType::Number->schema());
        self::assertEquals(Schema::boolean(), ScalarType::Boolean->schema());
    }
}
