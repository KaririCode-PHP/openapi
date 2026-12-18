<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Generator;

use BackedEnum;
use Closure;
use DateTimeInterface;
use KaririCode\OpenApi\Attribute\Component;
use KaririCode\OpenApi\Attribute\Property;
use KaririCode\OpenApi\Attribute\Undocumented;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Enum\ScalarType;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\ItemsOnNonArrayException;
use KaririCode\OpenApi\Exception\SchemaException;
use KaririCode\OpenApi\Exception\UnknownTypeException;
use KaririCode\OpenApi\Exception\UnsupportedTypeException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

/**
 * Reads JSON Schema from PHP types, so the classes an API already sends
 * and receives describe themselves. A class becomes an object component
 * with a property for each public property, in declaration order; a
 * backed enum becomes an enum component; a scalar, an array, a nullable or
 * a union type becomes the matching schema; DateTimeInterface becomes a
 * date-time string. #[Property] refines a property, #[Component] names and
 * describes a component, #[Undocumented] leaves a property out.
 *
 * A property is required when it has no default value, its own or its
 * promoted constructor parameter's: a value that the class cannot be
 * built without is one that JSON must carry (ADR-002).
 *
 * Preconditions: types are loaded or autoloadable. Component names are the
 * short class names unless #[Component(name:)] says otherwise, and one name
 * holds one type (OA_3842). Types JSON cannot carry fail with OA_3841: a
 * closure, a generator, callable, iterable, object, a pure enum, an
 * intersection, an interface.
 *
 * Thread-safety: stateless; each generate() call keeps its own state.
 *
 * Side effects: none; reflection loads classes through the autoloader.
 *
 * Example:
 *
 *     final readonly class Book
 *     {
 *         public function __construct(
 *             public int $id,
 *             #[OA\Property(description: 'Title as printed')]
 *             public string $title,
 *             public ?DateTimeImmutable $publishedAt = null,
 *         ) {}
 *     }
 *
 *     $book = new SchemaGenerator()->generate(Book::class);
 *     $book->schema;      // {"$ref": "#/components/schemas/Book"}
 *     $book->components;  // ['Book' => {type: object, properties: {id, title, publishedAt}, required: [id, title]}]
 *
 * References: JSON Schema 2020-12 validation §6–§7; OpenAPI Specification
 * 3.1.2, Schema Object; ADR-002.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
final readonly class SchemaGenerator
{
    /**
     * The schema of a class, an enum or a built-in type name (string, int,
     * float, bool, array, mixed, null, and the JSON names integer, number
     * and boolean).
     *
     * @throws SchemaException when the type, or a type inside it, has no JSON Schema
     * @throws DocumentException when an attribute breaks a rule of Schema
     */
    public function generate(string $type): GeneratedSchema
    {
        $found = new Registrations();
        $schema = $this->byName(name: $type, where: $type, found: $found);

        return new GeneratedSchema(schema: $schema, components: $found->components(), origins: $found->origins());
    }

    /**
     * @throws SchemaException when the type has no JSON Schema
     * @throws DocumentException when an attribute breaks a rule of Schema
     */
    private function byName(string $name, string $where, Registrations $found): Schema
    {
        $schema = self::builtIn($name);

        if ($schema !== null) {
            return $schema;
        }

        self::checkData($name, $where);

        if (class_exists($name) || interface_exists($name)) {
            return $this->byClass(class: new ReflectionClass($name), where: $where, found: $found);
        }

        throw UnknownTypeException::named($name);
    }

    /**
     * @param ReflectionClass<object> $class
     *
     * @throws SchemaException when the class has no JSON Schema
     * @throws DocumentException when an attribute breaks a rule of Schema
     */
    private function byClass(ReflectionClass $class, string $where, Registrations $found): Schema
    {
        $name = $class->getName();

        if (is_a($name, DateTimeInterface::class, true)) {
            return Schema::string('date-time');
        }

        if ($class->isInterface()) {
            throw UnsupportedTypeException::forInterface($where);
        }

        $component = self::componentAttribute($class)->name ?? $class->getShortName();
        $reference = Schema::ref($component);

        if ($found->claim($component, $name)) {
            $found->define($component, $class->isEnum() ? self::enumSchema($class, $where) : $this->objectSchema($class, $found));
        }

        return $reference;
    }

    /**
     * @param ReflectionClass<object> $class
     *
     * @throws SchemaException when a property has no JSON Schema
     * @throws DocumentException when an attribute breaks a rule of Schema
     */
    private function objectSchema(ReflectionClass $class, Registrations $found): Schema
    {
        $schema = Schema::object();

        foreach ($class->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || $property->getAttributes(Undocumented::class) !== []) {
                continue;
            }

            $attributes = $property->getAttributes(Property::class);
            $attribute = $attributes === [] ? null : $attributes[0]->newInstance();
            $schema = $schema->withProperty(
                name: $attribute->name ?? $property->getName(),
                schema: $this->propertySchema(property: $property, attribute: $attribute, found: $found),
                required: self::isRequired($property),
            );
        }

        $description = self::componentAttribute($class)?->description;

        return $description === null ? $schema : $schema->withDescription($description);
    }

    /**
     * @param ReflectionClass<object> $class
     *
     * @throws SchemaException when the enum is not backed
     * @throws DocumentException when it has no case, or #[Component] breaks a rule of Schema
     */
    private static function enumSchema(ReflectionClass $class, string $where): Schema
    {
        $name = $class->getName();

        if (!is_subclass_of($name, BackedEnum::class)) {
            throw UnsupportedTypeException::forPureEnum($where);
        }

        $schema = Schema::enum(array_map(static fn(BackedEnum $case): int|string => $case->value, $name::cases()));
        $description = self::componentAttribute($class)?->description;

        return $description === null ? $schema : $schema->withDescription($description);
    }

    /**
     * @throws SchemaException when the property's type has no JSON Schema
     * @throws DocumentException when the attribute breaks a rule of Schema
     */
    private function propertySchema(ReflectionProperty $property, ?Property $attribute, Registrations $found): Schema
    {
        $items = $attribute?->items;
        $schema = $items === null
            ? $this->typeSchema(type: $property->getType(), property: $property, found: $found)
            : $this->itemsSchema(items: $items, property: $property, found: $found);

        return $attribute === null ? $schema : self::bounds(self::describe($schema, $attribute), $attribute);
    }

    /**
     * @throws SchemaException when the property is not an array, or the items have no JSON Schema
     */
    private function itemsSchema(string|ScalarType $items, ReflectionProperty $property, Registrations $found): Schema
    {
        $type = $property->getType();

        if (!$type instanceof ReflectionNamedType || $type->getName() !== 'array') {
            throw ItemsOnNonArrayException::onProperty(self::where($property));
        }

        $schema = Schema::array($items instanceof ScalarType ? $items->schema() : $this->byName(name: $items, where: self::where($property), found: $found));

        return $type->allowsNull() ? $schema->nullable() : $schema;
    }

    /**
     * @throws SchemaException when the type has no JSON Schema
     */
    private function typeSchema(?ReflectionType $type, ReflectionProperty $property, Registrations $found): Schema
    {
        return match (true) {
            $type === null => Schema::any(),
            $type instanceof ReflectionNamedType => $this->namedSchema(type: $type, property: $property, found: $found),
            $type instanceof ReflectionUnionType => $this->unionSchema(type: $type, property: $property, found: $found),
            default => throw UnsupportedTypeException::forIntersection(self::where($property)),
        };
    }

    /**
     * @throws SchemaException when the type has no JSON Schema
     */
    private function namedSchema(ReflectionNamedType $type, ReflectionProperty $property, Registrations $found): Schema
    {
        $name = $type->getName();
        $schema = $name === 'self' || $name === 'static'
            ? $this->byClass(class: $property->getDeclaringClass(), where: self::where($property), found: $found)
            : $this->byName(name: $name, where: self::where($property), found: $found);

        return $type->allowsNull() && $name !== 'null' && $name !== 'mixed' ? $schema->nullable() : $schema;
    }

    /**
     * @throws SchemaException when a member of the union has no JSON Schema
     */
    private function unionSchema(ReflectionUnionType $type, ReflectionProperty $property, Registrations $found): Schema
    {
        $members = [];

        foreach ($type->getTypes() as $member) {
            if (!$member instanceof ReflectionNamedType || $member->getName() !== 'null') {
                $members[] = $this->typeSchema(type: $member, property: $property, found: $found);
            }
        }

        return Schema::anyOf(...$members, ...($type->allowsNull() ? [Schema::null()] : []));
    }

    private static function builtIn(string $name): ?Schema
    {
        return match (strtolower($name)) {
            'string' => Schema::string(),
            'int', 'integer' => Schema::integer(),
            'float', 'number' => Schema::number(),
            'bool', 'boolean' => Schema::boolean(),
            'true' => Schema::enum([true]),
            'false' => Schema::enum([false]),
            'null' => Schema::null(),
            'array' => Schema::array(),
            'mixed' => Schema::any(),
            default => null,
        };
    }

    /**
     * Refuses a type that PHP accepts and JSON cannot carry: code, an
     * iterable, an object of no named class, a closure.
     *
     * @throws UnsupportedTypeException when $name is not data
     */
    private static function checkData(string $name, string $where): void
    {
        $lower = strtolower($name);

        if (in_array($lower, ['callable', 'void', 'never'], true)) {
            throw UnsupportedTypeException::forCode($where);
        }

        if ($lower === 'iterable' || is_a($name, \Generator::class, true)) {
            throw UnsupportedTypeException::forIterable($where);
        }

        if ($lower === 'object') {
            throw UnsupportedTypeException::forObject($where);
        }

        if (is_a($name, Closure::class, true)) {
            throw UnsupportedTypeException::forClosure($where);
        }
    }

    /**
     * @throws DocumentException when a value of the attribute breaks a rule of Schema
     */
    private static function describe(Schema $schema, Property $attribute): Schema
    {
        $schema = $attribute->description === null ? $schema : $schema->withDescription($attribute->description);
        $schema = $attribute->format === null ? $schema : $schema->withFormat($attribute->format);
        $schema = $attribute->pattern === null ? $schema : $schema->withPattern($attribute->pattern);
        $schema = $attribute->examples === [] ? $schema : $schema->withExamples(...$attribute->examples);

        return $attribute->deprecated ? $schema->asDeprecated() : $schema;
    }

    /**
     * @throws DocumentException when a bound of the attribute breaks a rule of Schema
     */
    private static function bounds(Schema $schema, Property $attribute): Schema
    {
        $schema = $attribute->minimum === null ? $schema : $schema->withMinimum($attribute->minimum);
        $schema = $attribute->maximum === null ? $schema : $schema->withMaximum($attribute->maximum);

        return $attribute->minLength === null && $attribute->maxLength === null
            ? $schema
            : $schema->withLength($attribute->minLength ?? 0, $attribute->maxLength);
    }

    private static function isRequired(ReflectionProperty $property): bool
    {
        if (!$property->isPromoted()) {
            return !$property->hasDefaultValue();
        }

        $parameter = new ReflectionParameter([$property->getDeclaringClass()->getName(), '__construct'], $property->getName());

        return !$parameter->isDefaultValueAvailable();
    }

    /**
     * @param ReflectionClass<object> $class
     */
    private static function componentAttribute(ReflectionClass $class): ?Component
    {
        $attributes = $class->getAttributes(Component::class);

        return $attributes === [] ? null : $attributes[0]->newInstance();
    }

    private static function where(ReflectionProperty $property): string
    {
        return $property->getDeclaringClass()->getName() . '::$' . $property->getName();
    }
}
