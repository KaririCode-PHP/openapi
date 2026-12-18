<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use KaririCode\OpenApi\Core\Model\JsonValue;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidComponentNameException;
use KaririCode\OpenApi\Exception\InvalidJsonValueException;
use KaririCode\OpenApi\Exception\InvalidSchemaException;
use KaririCode\OpenApi\Exception\OaCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Schema::class)]
#[CoversClass(JsonValue::class)]
final class SchemaTest extends TestCase
{
    #[Test]
    public function namedConstructorsSetTheTypeAndTheFormat(): void
    {
        self::assertSame([], Schema::any()->keywords);
        self::assertSame(['type' => ['string']], Schema::string()->keywords);
        self::assertSame(['type' => ['string'], 'format' => 'uuid'], Schema::string('uuid')->keywords);
        self::assertSame(['type' => ['integer'], 'format' => 'int64'], Schema::integer('int64')->keywords);
        self::assertSame(['type' => ['number'], 'format' => 'double'], Schema::number('double')->keywords);
        self::assertSame(['type' => ['integer']], Schema::integer()->keywords);
        self::assertSame(['type' => ['number']], Schema::number()->keywords);
        self::assertSame(['type' => ['boolean']], Schema::boolean()->keywords);
        self::assertSame(['type' => ['null']], Schema::null()->keywords);
        self::assertSame(['type' => ['array']], Schema::array()->keywords);
        self::assertEquals(['type' => ['array'], 'items' => Schema::string()], Schema::array(Schema::string())->keywords);
    }

    #[Test]
    public function anEmptyFormatIsRefused(): void
    {
        $this->expectExceptionObject(InvalidSchemaException::emptyText('format'));

        Schema::string('');
    }

    #[Test]
    public function anObjectKeepsItsPropertiesInOrderAndListsWhatIsRequired(): void
    {
        $schema = Schema::object(['id' => Schema::integer(), 'title' => Schema::string()], required: ['title']);

        self::assertSame(['type', 'properties', 'required'], array_keys($schema->keywords));
        self::assertSame(['id', 'title'], array_keys($schema->keywords['properties'] ?? []));
        self::assertSame(['title'], $schema->keywords['required'] ?? null);
        self::assertSame(['type' => ['object']], Schema::object()->keywords);
    }

    #[Test]
    public function requiredMustNameADefinedProperty(): void
    {
        try {
            Schema::object(['id' => Schema::integer()], required: ['id', 'title']);
            self::fail('a required name without its property must fail');
        } catch (InvalidSchemaException $e) {
            self::assertSame(OaCode::InvalidSchema, $e->errorCode);
            self::assertSame('[OA_3807] Schema keyword required names "title", which properties does not define.', $e->getMessage());
            self::assertSame('title', $e->property);
        }
    }

    #[Test]
    public function withPropertyAppendsReplacesInPlaceAndListsARequiredNameOnce(): void
    {
        $schema = Schema::object()
            ->withProperty('a', Schema::string(), required: true)
            ->withProperty('b', Schema::integer())
            ->withProperty('a', Schema::boolean(), required: true);

        self::assertSame(['a', 'b'], array_keys($schema->keywords['properties'] ?? []));
        self::assertEquals(Schema::boolean(), $schema->keywords['properties']['a'] ?? null);
        self::assertSame(['a'], $schema->keywords['required'] ?? null);
        self::assertSame(['a', 'b'], Schema::object()->withProperty('a', Schema::string(), true)->withProperty('b', Schema::string(), true)->keywords['required'] ?? null);
        self::assertArrayNotHasKey('required', Schema::object()->withProperty('x', Schema::string())->keywords);
    }

    #[Test]
    public function aReferencePointsAtTheComponentsAndChecksTheName(): void
    {
        self::assertSame(['$ref' => '#/components/schemas/Book.v2_x-y'], Schema::ref('Book.v2_x-y')->keywords);

        $this->expectExceptionObject(InvalidComponentNameException::named('Not a name'));

        Schema::ref('Not a name');
    }

    /**
     * @return iterable<string, array{list<mixed>, array<string, mixed>}>
     */
    public static function enums(): iterable
    {
        yield 'strings' => [['a', 'b'], ['type' => ['string'], 'enum' => ['a', 'b']]];
        yield 'integers' => [[1, 2], ['type' => ['integer'], 'enum' => [1, 2]]];
        yield 'numbers' => [[1, 2.5], ['type' => ['number'], 'enum' => [1, 2.5]]];
        yield 'booleans' => [[true], ['type' => ['boolean'], 'enum' => [true]]];
        yield 'mixed' => [['a', 1], ['enum' => ['a', 1]]];
        yield 'with null' => [['a', null], ['enum' => ['a', null]]];
    }

    /**
     * @param list<mixed> $values
     * @param array<string, mixed> $keywords
     */
    #[Test]
    #[DataProvider('enums')]
    public function anEnumTakesItsTypeFromItsValues(array $values, array $keywords): void
    {
        self::assertSame($keywords, Schema::enum($values)->keywords);
    }

    #[Test]
    public function anEnumKeepsTheValuesAsAList(): void
    {
        self::assertSame(['type' => ['string'], 'enum' => ['x', 'y']], Schema::enum(['k' => 'x', 'l' => 'y'])->keywords);
    }

    #[Test]
    public function anEmptyEnumIsRefused(): void
    {
        $this->expectExceptionObject(InvalidSchemaException::emptyEnum());

        Schema::enum([]);
    }

    #[Test]
    public function anEnumValueMustBeAJsonScalar(): void
    {
        $this->expectExceptionObject(InvalidJsonValueException::inKeyword('enum'));

        Schema::enum(['a', ['nested']]);
    }

    #[Test]
    public function anEnumValueCannotBeInfinite(): void
    {
        $this->expectExceptionObject(InvalidJsonValueException::inKeyword('enum'));

        Schema::enum([INF]);
    }

    #[Test]
    public function compositionsKeepTheirSchemasInOrder(): void
    {
        $a = Schema::string();
        $b = Schema::integer();

        self::assertEquals(['allOf' => [$a, $b]], Schema::allOf($a, $b)->keywords);
        self::assertEquals(['anyOf' => [$a]], Schema::anyOf($a)->keywords);
        self::assertEquals(['oneOf' => [$b, $a]], Schema::oneOf(first: $b, second: $a)->keywords);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function compositionKeywords(): iterable
    {
        yield 'allOf' => ['allOf'];
        yield 'anyOf' => ['anyOf'];
        yield 'oneOf' => ['oneOf'];
    }

    #[Test]
    #[DataProvider('compositionKeywords')]
    public function aCompositionNeedsASchema(string $keyword): void
    {
        $this->expectExceptionObject(InvalidSchemaException::emptyComposition($keyword));

        match ($keyword) {
            'allOf' => Schema::allOf(),
            'anyOf' => Schema::anyOf(),
            default => Schema::oneOf(),
        };
    }

    #[Test]
    public function nullableAddsNullToTheTypeOnce(): void
    {
        self::assertSame(['type' => ['string', 'null']], Schema::string()->nullable()->keywords);
        self::assertSame(['type' => ['string', 'null']], Schema::string()->nullable()->nullable()->keywords);
        self::assertSame(['type' => ['null']], Schema::null()->nullable()->keywords);
    }

    #[Test]
    public function nullableAddsNullToAnEnumOnce(): void
    {
        self::assertSame(['type' => ['string', 'null'], 'enum' => ['a', null]], Schema::enum(['a'])->nullable()->keywords);
        self::assertSame(['enum' => ['a', 1, null]], Schema::enum(['a', 1])->nullable()->keywords);
        self::assertSame(['enum' => ['a', null]], Schema::enum(['a', null])->nullable()->keywords);
    }

    #[Test]
    public function nullableWrapsAReferenceAndLeavesTheEmptySchemaAlone(): void
    {
        self::assertEquals(['anyOf' => [Schema::ref('Book'), Schema::null()]], Schema::ref('Book')->nullable()->keywords);
        self::assertSame([], Schema::any()->nullable()->keywords);
    }

    #[Test]
    public function textKeywordsAreSetAndRefusedWhenEmpty(): void
    {
        $schema = Schema::string()->withTitle('Title')->withDescription('About')->withFormat('email')->withPattern('^a$');

        self::assertSame(['type' => ['string'], 'title' => 'Title', 'description' => 'About', 'format' => 'email', 'pattern' => '^a$'], $schema->keywords);

        foreach (['withTitle' => 'title', 'withDescription' => 'description', 'withPattern' => 'pattern', 'withFormat' => 'format'] as $method => $keyword) {
            try {
                Schema::string()->{$method}('');
                self::fail($method . ' must refuse an empty text');
            } catch (DocumentException $e) {
                self::assertSame("[OA_3807] Schema keyword {$keyword} needs a non-empty text.", $e->getMessage());
            }
        }
    }

    #[Test]
    public function aDefaultAndExamplesHoldJsonValues(): void
    {
        $schema = Schema::string()->withDefault(null)->withExamples('a', ['b' => [1, 2.5, true]]);

        self::assertSame(['type' => ['string'], 'default' => null, 'examples' => ['a', ['b' => [1, 2.5, true]]]], $schema->keywords);
        self::assertSame(['x', 'y'], Schema::string()->withExamples('x', more: 'y')->keywords['examples'] ?? null);
        self::assertSame([1, 2, 3], Schema::integer()->withExamples(1, 2, 3)->keywords['examples'] ?? null);
    }

    #[Test]
    public function aDefaultWithoutAJsonFormIsRefused(): void
    {
        $this->expectExceptionObject(InvalidJsonValueException::inKeyword('default'));

        Schema::string()->withDefault(['ok', new stdClass()]);
    }

    #[Test]
    public function anExampleWithoutAJsonFormIsRefused(): void
    {
        $this->expectExceptionObject(InvalidJsonValueException::inKeyword('examples'));

        Schema::number()->withExamples(1, NAN);
    }

    #[Test]
    public function lengthsLeaveOutTheDefaultLowerBound(): void
    {
        self::assertSame(['type' => ['string'], 'minLength' => 1, 'maxLength' => 5], Schema::string()->withLength(1, 5)->keywords);
        self::assertSame(['type' => ['string'], 'maxLength' => 5], Schema::string()->withLength(0, 5)->keywords);
        self::assertSame(['type' => ['string'], 'minLength' => 2], Schema::string()->withLength(1, 5)->withLength(2)->keywords);
        self::assertSame(['type' => ['string'], 'minLength' => 3, 'maxLength' => 3], Schema::string()->withLength(3, 3)->keywords);
    }

    #[Test]
    public function itemCountsLeaveOutTheDefaultLowerBound(): void
    {
        $items = Schema::array()->withItemCount(1, 10, unique: true)->keywords;

        self::assertSame(['type' => ['array'], 'minItems' => 1, 'maxItems' => 10, 'uniqueItems' => true], $items);
        self::assertSame(['type' => ['array'], 'maxItems' => 4], Schema::array()->withItemCount(0, 4)->keywords);
        self::assertSame(['type' => ['array'], 'minItems' => 2], Schema::array()->withItemCount(1, 10, true)->withItemCount(2)->keywords);
    }

    /**
     * @return iterable<string, array{string, int, int|null, InvalidSchemaException}>
     */
    public static function brokenRanges(): iterable
    {
        yield 'negative length' => ['withLength', -1, null, InvalidSchemaException::negative('minLength')];
        yield 'length above its bound' => ['withLength', 5, 4, InvalidSchemaException::lowerPastUpper('minLength')];
        yield 'negative count' => ['withItemCount', -1, null, InvalidSchemaException::negative('minItems')];
        yield 'count above its bound' => ['withItemCount', 2, 1, InvalidSchemaException::lowerPastUpper('minItems')];
    }

    #[Test]
    #[DataProvider('brokenRanges')]
    public function aBrokenRangeIsRefused(string $method, int $min, ?int $max, InvalidSchemaException $expected): void
    {
        $this->expectExceptionObject($expected);

        Schema::string()->{$method}($min, $max);
    }

    #[Test]
    public function boundsReplaceTheirOtherForm(): void
    {
        self::assertSame(['type' => ['integer'], 'minimum' => 1], Schema::integer()->withMinimum(1)->keywords);
        self::assertSame(['type' => ['integer'], 'exclusiveMinimum' => 1], Schema::integer()->withMinimum(5)->withMinimum(1, exclusive: true)->keywords);
        self::assertSame(['type' => ['integer'], 'minimum' => 2], Schema::integer()->withMinimum(1, true)->withMinimum(2)->keywords);
        self::assertSame(['type' => ['number'], 'maximum' => 9.5], Schema::number()->withMaximum(9.5)->keywords);
        self::assertSame(['type' => ['number'], 'exclusiveMaximum' => 9], Schema::number()->withMaximum(1)->withMaximum(9, exclusive: true)->keywords);
        self::assertSame(['type' => ['number'], 'maximum' => 3], Schema::number()->withMaximum(9, true)->withMaximum(3)->keywords);
    }

    #[Test]
    public function equalBoundsPassUnlessOneIsExclusive(): void
    {
        self::assertSame(['type' => ['integer'], 'minimum' => 3, 'maximum' => 3], Schema::integer()->withMinimum(3)->withMaximum(3)->keywords);

        foreach ([[true, false], [false, true]] as [$exclusiveMinimum, $exclusiveMaximum]) {
            try {
                Schema::integer()->withMinimum(3, $exclusiveMinimum)->withMaximum(3, $exclusiveMaximum);
                self::fail('an exclusive bound equal to the other leaves no value');
            } catch (DocumentException $e) {
                self::assertSame('[OA_3807] Schema keyword minimum must not pass the maximum.', $e->getMessage());
            }
        }
    }

    #[Test]
    public function exclusiveBoundsBelowTheOtherBoundPass(): void
    {
        self::assertSame(['type' => ['integer'], 'exclusiveMinimum' => 1, 'maximum' => 5], Schema::integer()->withMinimum(1, true)->withMaximum(5)->keywords);
        self::assertSame(['type' => ['integer'], 'minimum' => 1, 'exclusiveMaximum' => 2], Schema::integer()->withMinimum(1)->withMaximum(2, true)->keywords);
    }

    #[Test]
    public function aLowerBoundAboveTheUpperOneIsRefused(): void
    {
        $this->expectExceptionObject(InvalidSchemaException::minimumPastMaximum());

        Schema::integer()->withMaximum(2)->withMinimum(3);
    }

    #[Test]
    public function aBoundMustBeFinite(): void
    {
        try {
            Schema::number()->withMinimum(NAN);
            self::fail('NAN is not a bound');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3807] Schema keyword minimum must be a finite number.', $e->getMessage());
        }

        $this->expectExceptionObject(InvalidSchemaException::notFinite('maximum'));

        Schema::number()->withMaximum(-INF);
    }

    #[Test]
    public function multipleOfIsAboveZero(): void
    {
        self::assertSame(['type' => ['number'], 'multipleOf' => 0.5], Schema::number()->withMultipleOf(0.5)->keywords);

        foreach ([0, -2] as $value) {
            try {
                Schema::integer()->withMultipleOf($value);
                self::fail('multipleOf must be above 0');
            } catch (DocumentException $e) {
                self::assertSame('[OA_3807] Schema keyword multipleOf must be above 0.', $e->getMessage());
            }
        }

        $this->expectExceptionObject(InvalidSchemaException::notFinite('multipleOf'));

        Schema::number()->withMultipleOf(INF);
    }

    #[Test]
    public function flagsAndAdditionalPropertiesAreSet(): void
    {
        $schema = Schema::object()->withAdditionalProperties(false)->asDeprecated()->asReadOnly()->asWriteOnly();

        self::assertSame(['type' => ['object'], 'additionalProperties' => false, 'deprecated' => true, 'readOnly' => true, 'writeOnly' => true], $schema->keywords);
        self::assertEquals(Schema::string(), Schema::object()->withAdditionalProperties(Schema::string())->keywords['additionalProperties'] ?? null);
    }

    #[Test]
    public function referencesAreFoundWhereverASchemaHoldsAnother(): void
    {
        $schema = Schema::object(['a' => Schema::ref('A'), 'list' => Schema::array(Schema::ref('B'))])
            ->withAdditionalProperties(Schema::ref('C'));
        $composed = Schema::anyOf(Schema::allOf(Schema::ref('D')), Schema::oneOf(Schema::ref('E'), Schema::ref('A')));

        self::assertSame(['A', 'B', 'C'], $schema->references());
        self::assertSame(['D', 'E', 'A'], $composed->references());
        self::assertSame(['F'], Schema::ref('F')->references());
        self::assertSame([], Schema::object()->withAdditionalProperties(true)->references());
    }
}
