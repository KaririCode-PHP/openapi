<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidJsonValueException;

/**
 * Checks that a PHP value has a JSON form before the model keeps it as a
 * default, an example or an enum value: null, a boolean, an integer, a
 * finite float, a string, or an array of those. Objects, resources and
 * the floats NAN and INF have none, and would otherwise fail only when the
 * document is written, far from the code that put them there.
 *
 * Preconditions: $keyword names the JSON Schema keyword that holds the
 * value: enum, default or examples.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     JsonValue::check(['a', 1, null], 'default');   // passes
 *     JsonValue::check(NAN, 'default');              // throws OA_3808
 *     JsonValue::checkAll($examples, 'examples');
 *
 * References: RFC 8259 §3 (JSON values) and §6 (numbers); ADR-001.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8259#section-3
 *
 * @internal
 */
final readonly class JsonValue
{
    /**
     * @phpstan-assert scalar|array<array-key, mixed>|null $value
     * @psalm-assert scalar|array<array-key, mixed>|null $value
     *
     * @throws DocumentException when the value, or a value inside it, has no JSON form
     */
    public static function check(mixed $value, string $keyword): void
    {
        self::checkAll([$value], $keyword);
    }

    /**
     * Checks each value of $values, and each value inside them.
     *
     * @param array<array-key, mixed> $values
     *
     * @throws DocumentException when a value has no JSON form
     */
    public static function checkAll(array $values, string $keyword): void
    {
        array_walk_recursive($values, static function (mixed $item) use ($keyword): void {
            if (!self::isScalar($item)) {
                throw InvalidJsonValueException::inKeyword($keyword);
            }
        });
    }

    /**
     * The values of an enum: JSON scalars only, in the order given.
     *
     * @param array<array-key, mixed> $values
     *
     * @return list<scalar|null>
     *
     * @throws DocumentException when a value is not a JSON scalar
     */
    public static function scalars(array $values, string $keyword): array
    {
        $scalars = [];

        foreach ($values as $value) {
            if (!self::isScalar($value)) {
                throw InvalidJsonValueException::inKeyword($keyword);
            }

            $scalars[] = $value;
        }

        return $scalars;
    }

    /**
     * @phpstan-assert-if-true scalar|null $value
     * @psalm-assert-if-true scalar|null $value
     */
    private static function isScalar(mixed $value): bool
    {
        return $value === null || is_bool($value) || is_int($value) || is_string($value) || (is_float($value) && is_finite($value));
    }
}
