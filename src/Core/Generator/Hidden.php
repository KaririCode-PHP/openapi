<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Generator;

use KaririCode\OpenApi\Attribute\Undocumented;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Whether #[Undocumented] leaves a method or a property out of the document.
 * PHP inherits no attribute, and this is the one that keeps something
 * private: so it counts on the class itself, on each class it extends and
 * on each interface it implements, and on the same method or property
 * there. What a class hides, one that extends it does not publish.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Hidden::method(new ReflectionClass(CacheController::class), 'flush');   // true when InternalController is #[Undocumented]
 *     Hidden::property(new ReflectionProperty(Customer::class, 'notes'));
 *
 * References: PHP attributes (Reflection*::getAttributes()); ADR-002;
 * ADR-003.
 *
 * @see https://www.php.net/manual/en/language.attributes.reflection.php
 *
 * @internal
 */
final readonly class Hidden
{
    /** @param ReflectionClass<object> $class */
    public static function method(ReflectionClass $class, string $method): bool
    {
        return array_any(
            self::lineage($class),
            static fn(ReflectionClass $type): bool => self::isMarked($type) || ($type->hasMethod($method) && self::isMarked($type->getMethod($method))),
        );
    }

    /** The class of a property hides its routes and not its properties, so only the property counts. */
    public static function property(ReflectionProperty $property): bool
    {
        $name = $property->getName();

        return array_any(
            self::lineage($property->getDeclaringClass()),
            static fn(ReflectionClass $type): bool => $type->hasProperty($name) && self::isMarked($type->getProperty($name)),
        );
    }

    /**
     * @param ReflectionClass<object> $class
     *
     * @return list<ReflectionClass<object>> the class, those it extends and the interfaces it implements
     */
    private static function lineage(ReflectionClass $class): array
    {
        $types = array_values($class->getInterfaces());

        for ($type = $class; $type !== false; $type = $type->getParentClass()) {
            $types[] = $type;
        }

        return $types;
    }

    /** @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty $member */
    private static function isMarked(ReflectionClass|ReflectionMethod|ReflectionProperty $member): bool
    {
        return $member->getAttributes(Undocumented::class) !== [];
    }
}
