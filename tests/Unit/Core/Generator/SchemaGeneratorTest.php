<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Generator;

use Countable;
use DateTimeImmutable;
use KaririCode\OpenApi\Core\Generator\GeneratedSchema;
use KaririCode\OpenApi\Core\Generator\Registrations;
use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\ComponentNameTakenException;
use KaririCode\OpenApi\Exception\OaCode;
use KaririCode\OpenApi\Exception\OpenApiException;
use KaririCode\OpenApi\Tests\Support\Fixture\Author;
use KaririCode\OpenApi\Tests\Support\Fixture\Book;
use KaririCode\OpenApi\Tests\Support\Fixture\BookStatus;
use KaririCode\OpenApi\Tests\Support\Fixture\Catalog\Item as CatalogItem;
use KaririCode\OpenApi\Tests\Support\Fixture\Customer;
use KaririCode\OpenApi\Tests\Support\Fixture\Hollow;
use KaririCode\OpenApi\Tests\Support\Fixture\Node;
use KaririCode\OpenApi\Tests\Support\Fixture\NotFound;
use KaririCode\OpenApi\Tests\Support\Fixture\Orders\Item as OrderItem;
use KaririCode\OpenApi\Tests\Support\Fixture\Orders\Order;
use KaririCode\OpenApi\Tests\Support\Fixture\Priority;
use KaririCode\OpenApi\Tests\Support\Fixture\Scalars;
use KaririCode\OpenApi\Tests\Support\Fixture\Suit;
use KaririCode\OpenApi\Tests\Support\Fixture\WithBadComponentName;
use KaririCode\OpenApi\Tests\Support\Fixture\WithClosure;
use KaririCode\OpenApi\Tests\Support\Fixture\WithGenerator;
use KaririCode\OpenApi\Tests\Support\Fixture\WithInterface;
use KaririCode\OpenApi\Tests\Support\Fixture\WithIntersection;
use KaririCode\OpenApi\Tests\Support\Fixture\WithItemsOnString;
use KaririCode\OpenApi\Tests\Support\Fixture\WithIterable;
use KaririCode\OpenApi\Tests\Support\Fixture\WithObject;
use KaririCode\OpenApi\Tests\Support\Fixture\WithSuit;
use KaririCode\OpenApi\Tests\Support\Fixture\WithUnknownItems;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SchemaGenerator::class)]
#[CoversClass(GeneratedSchema::class)]
#[CoversClass(Registrations::class)]
final class SchemaGeneratorTest extends TestCase
{
    #[Test]
    public function aClassBecomesAReferenceToTheComponentsItNeeds(): void
    {
        $book = new SchemaGenerator()->generate(Book::class);

        self::assertEquals(Schema::ref('Book'), $book->schema);
        self::assertEquals(
            [
                'Book' => Schema::object(
                    [
                        'id' => Schema::integer(),
                        'title' => Schema::string()->withDescription('Title as printed')->withLength(1, 200),
                        'status' => Schema::ref('BookStatus'),
                        'authors' => Schema::array(Schema::ref('Author')),
                        'published_at' => Schema::string('date-time')->nullable(),
                    ],
                    ['id', 'title', 'status', 'authors'],
                )->withDescription('A book of the catalogue'),
                'BookStatus' => Schema::enum(['draft', 'published'])->withDescription('Where a book is in its life'),
                'Author' => Schema::object(['name' => Schema::string(), 'mentor' => Schema::ref('Author')->nullable()], ['name']),
            ],
            $book->components,
        );
        self::assertSame(['Book' => Book::class, 'BookStatus' => BookStatus::class, 'Author' => Author::class], $book->origins);
    }

    #[Test]
    public function aPropertyKeepsItsDeclarationOrder(): void
    {
        $properties = new SchemaGenerator()->generate(Book::class)->components['Book']->keywords['properties'] ?? [];

        self::assertSame(['id', 'title', 'status', 'authors', 'published_at'], array_keys($properties));
    }

    #[Test]
    public function scalarsNullablesUnionsAndAttributesBecomeTheirSchemas(): void
    {
        $scalars = new SchemaGenerator()->generate(Scalars::class);
        $expected = Schema::object(
            [
                'count' => Schema::integer(),
                'ratio' => Schema::number(),
                'active' => Schema::boolean(),
                'nickname' => Schema::string()->nullable(),
                'bag' => Schema::array(),
                'anything' => Schema::any(),
                'code' => Schema::anyOf(Schema::string(), Schema::integer()),
                'maybe' => Schema::anyOf(Schema::string(), Schema::integer(), Schema::null()),
                'yes' => Schema::enum([true]),
                'no' => Schema::enum([false]),
                'nothing' => Schema::null(),
                'when' => Schema::string('date-time'),
                'untyped' => Schema::any(),
                'priority' => Schema::ref('Priority'),
                'labels' => Schema::array(Schema::string())->nullable()->withDescription('Labels, if any'),
                'email' => Schema::string()->withFormat('email')->withPattern('^\S+@\S+$')->withExamples('ada@example.com')->asDeprecated(),
                'rating' => Schema::integer()->withMinimum(1)->withMaximum(10),
                'code3' => Schema::string()->withLength(0, 3),
                'code2' => Schema::string()->withLength(2),
            ],
            ['count', 'nickname', 'anything', 'code', 'when'],
        );

        self::assertEquals(['Scalars' => $expected, 'Priority' => Schema::enum([1, 2])], $scalars->components);
    }

    #[Test]
    public function aClassThatRefersToItselfGetsAReferenceAndOnlyPublicInstanceProperties(): void
    {
        $node = new SchemaGenerator()->generate(Node::class);

        self::assertEquals(Schema::ref('TreeNode'), $node->schema);
        self::assertEquals(
            [
                'TreeNode' => Schema::object(
                    ['parent' => Schema::ref('TreeNode')->nullable(), 'children' => Schema::array(Schema::ref('TreeNode')), 'label' => Schema::string()],
                    ['label'],
                ),
            ],
            $node->components,
        );
        self::assertSame(['TreeNode' => Node::class], $node->origins);
    }

    /**
     * @return iterable<string, array{string, Schema}>
     */
    public static function builtInNames(): iterable
    {
        yield 'string' => ['string', Schema::string()];
        yield 'int' => ['int', Schema::integer()];
        yield 'integer' => ['integer', Schema::integer()];
        yield 'float' => ['float', Schema::number()];
        yield 'number' => ['number', Schema::number()];
        yield 'bool' => ['bool', Schema::boolean()];
        yield 'boolean' => ['Boolean', Schema::boolean()];
        yield 'true' => ['true', Schema::enum([true])];
        yield 'false' => ['false', Schema::enum([false])];
        yield 'null' => ['null', Schema::null()];
        yield 'array' => ['array', Schema::array()];
        yield 'mixed' => ['mixed', Schema::any()];
        yield 'a date' => [DateTimeImmutable::class, Schema::string('date-time')];
    }

    #[Test]
    #[DataProvider('builtInNames')]
    public function aBuiltInNameNeedsNoComponent(string $type, Schema $schema): void
    {
        $generated = new SchemaGenerator()->generate($type);

        self::assertEquals($schema, $generated->schema);
        self::assertSame([], $generated->components);
        self::assertSame([], $generated->origins);
    }

    #[Test]
    public function aBackedEnumBecomesAnEnumComponent(): void
    {
        $priority = new SchemaGenerator()->generate(Priority::class);

        self::assertEquals(Schema::ref('Priority'), $priority->schema);
        self::assertEquals(['Priority' => Schema::enum([1, 2])], $priority->components);
    }

    /**
     * @return iterable<string, array{string, OaCode, string}>
     */
    public static function typesWithoutASchema(): iterable
    {
        $fixture = 'KaririCode\\\\OpenApi\\\\Tests\\\\Support\\\\Fixture\\\\';

        yield 'closure' => [WithClosure::class, OaCode::UnsupportedType, "\"{$fixture}WithClosure::\$callback\" has no JSON Schema: a closure is code, not data."];
        yield 'generator' => [WithGenerator::class, OaCode::UnsupportedType, "\"{$fixture}WithGenerator::\$values\" has no JSON Schema: an iterable may be a generator, which yields its values once."];
        yield 'iterable' => [WithIterable::class, OaCode::UnsupportedType, "\"{$fixture}WithIterable::\$values\" has no JSON Schema: an iterable may be a generator, which yields its values once."];
        yield 'object' => [WithObject::class, OaCode::UnsupportedType, "\"{$fixture}WithObject::\$value\" has no JSON Schema: an object of no named class has no properties to read."];
        yield 'intersection' => [WithIntersection::class, OaCode::UnsupportedType, "\"{$fixture}WithIntersection::\$values\" has no JSON Schema: an intersection type names no single shape."];
        yield 'interface' => [WithInterface::class, OaCode::UnsupportedType, "\"{$fixture}WithInterface::\$values\" has no JSON Schema: an interface names no properties to read."];
        yield 'pure enum property' => [WithSuit::class, OaCode::UnsupportedType, "\"{$fixture}WithSuit::\$suit\" has no JSON Schema: a pure enum has no value JSON can carry; give it a backing type."];
        yield 'pure enum' => [Suit::class, OaCode::UnsupportedType, "\"{$fixture}Suit\" has no JSON Schema: a pure enum has no value JSON can carry; give it a backing type."];
        yield 'items on a string' => [WithItemsOnString::class, OaCode::ItemsOnNonArray, "Property \"{$fixture}WithItemsOnString::\$name\" declares items but is not an array."];
        yield 'unknown items' => [WithUnknownItems::class, OaCode::UnknownType, 'Type "No\\\\Such\\\\Thing" is neither a PHP built-in type nor a loaded class or enum.'];
        yield 'unknown class' => ['No\\Such\\Thing', OaCode::UnknownType, 'Type "No\\\\Such\\\\Thing" is neither a PHP built-in type nor a loaded class or enum.'];
        yield 'callable' => ['callable', OaCode::UnsupportedType, '"callable" has no JSON Schema: it is code, not data.'];
        yield 'void' => ['void', OaCode::UnsupportedType, '"void" has no JSON Schema: it is code, not data.'];
        yield 'never' => ['never', OaCode::UnsupportedType, '"never" has no JSON Schema: it is code, not data.'];
        yield 'iterable name' => ['Iterable', OaCode::UnsupportedType, '"Iterable" has no JSON Schema: an iterable may be a generator, which yields its values once.'];
        yield 'object name' => ['object', OaCode::UnsupportedType, '"object" has no JSON Schema: an object of no named class has no properties to read.'];
        yield 'object name in capitals' => ['OBJECT', OaCode::UnsupportedType, '"OBJECT" has no JSON Schema: an object of no named class has no properties to read.'];
        yield 'void in another case' => ['Void', OaCode::UnsupportedType, '"Void" has no JSON Schema: it is code, not data.'];
        yield 'interface name' => [Countable::class, OaCode::UnsupportedType, '"Countable" has no JSON Schema: an interface names no properties to read.'];
        yield 'two classes for one name' => [Order::class, OaCode::ComponentNameTaken, "Component name \"Item\" belongs to \"{$fixture}Orders\\\\Item\"; give \"{$fixture}Catalog\\\\Item\" another one with #[Component(name: ...)]."];
        yield 'an enum without cases' => [Hollow::class, OaCode::InvalidSchema, 'Schema keyword enum needs at least one value.'];
        yield 'a component name that is not one' => [WithBadComponentName::class, OaCode::InvalidComponentName, 'Component name "Not a name" must match ^[a-zA-Z0-9.\-_]+$.'];
    }

    #[Test]
    #[DataProvider('typesWithoutASchema')]
    public function aTypeWithoutASchemaFailsWithItsCode(string $type, OaCode $code, string $message): void
    {
        try {
            new SchemaGenerator()->generate($type);
            self::fail($type . ' must fail');
        } catch (OpenApiException $e) {
            self::assertSame($code, $e->errorCode);
            self::assertSame("[OA_{$code->value}] {$message}", $e->getMessage());
        }
    }

    #[Test]
    public function generatedComponentsGoIntoADocument(): void
    {
        $document = new SchemaGenerator()->generate(Book::class)->into(new Document(new Info('t', '1')));

        self::assertEqualsCanonicalizing(['Author', 'Book', 'BookStatus'], array_keys($document->components->schemas));
        self::assertEquals(Schema::enum(['draft', 'published'])->withDescription('Where a book is in its life'), $document->components->schemas['BookStatus']);
    }

    #[Test]
    public function aComponentNameTheDocumentUsesForAnotherSchemaFails(): void
    {
        $document = new Document(new Info('t', '1'))->withSchema('Author', Schema::string());

        $this->expectExceptionObject(ComponentConflictException::schemaDefinedTwice('Author'));

        new SchemaGenerator()->generate(Author::class)->into($document);
    }

    #[Test]
    public function eachRunKeepsItsOwnRegistrations(): void
    {
        $generator = new SchemaGenerator();

        self::assertEquals($generator->generate(CatalogItem::class)->components, ['Item' => Schema::object(['sku' => Schema::string()], ['sku'])]);
        self::assertEquals($generator->generate(OrderItem::class)->components, ['Item' => Schema::object(['quantity' => Schema::integer()], ['quantity'])]);
    }

    #[Test]
    public function registrationsClaimANameOncePerType(): void
    {
        $found = new Registrations();

        self::assertTrue($found->claim('Book', Book::class));
        self::assertFalse($found->claim('Book', Book::class));
        $found->define('Book', Schema::object());
        self::assertEquals(['Book' => Schema::object()], $found->components());
        self::assertSame(['Book' => Book::class], $found->origins());

        $this->expectExceptionObject(ComponentNameTakenException::claimed('Book', Book::class, Author::class));

        $found->claim('Book', Author::class);
    }

    /** PHP inherits no attribute, and this is the one that keeps something private. */
    #[Test]
    #[Group('fail-closed')]
    public function aPropertyThatAClassHidesStaysHiddenWhereItIsDeclaredAgain(): void
    {
        $generated = new SchemaGenerator()->generate(Customer::class);

        self::assertSame(['city', 'name'], self::sorted(array_keys($generated->components['Customer']->keywords['properties'] ?? [])));
    }

    /** A component named by digits ended in a TypeError, because PHP holds such an array key as an integer. */
    #[Test]
    public function aComponentMayBeNamedByDigits(): void
    {
        $generated = new SchemaGenerator()->generate(NotFound::class);
        $document = $generated->into(new Document(new Info('t', '1')));

        self::assertSame('#/components/schemas/404', $generated->schema->keywords['$ref'] ?? null);
        self::assertSame(['404'], array_map(strval(...), array_keys($document->components->schemas)));
        self::assertSame($document, $generated->into($document));
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private static function sorted(array $names): array
    {
        sort($names);

        return $names;
    }
}
