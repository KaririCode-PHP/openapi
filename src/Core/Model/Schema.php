<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidComponentNameException;
use KaririCode\OpenApi\Exception\InvalidSchemaException;

/**
 * A JSON Schema 2020-12 schema, the dialect OpenAPI 3.1 uses for the shape
 * of a body, a parameter or a component. It holds the keywords of the
 * applicator and validation vocabularies that describe an API's data:
 * types and formats, enums, defaults and examples, the bounds of numbers,
 * strings and arrays, the properties of an object, references to
 * components and the composition keywords.
 *
 * A schema is built by a named constructor and refined by the with*()
 * methods, each of which returns a new schema. $keywords holds what
 * JsonWriter writes, in the order it writes it; a single type is written
 * as a string, several as an array.
 *
 * Preconditions: a reference names a component that the document defines
 * when it is written; lengths and item counts are 0 or more and a lower
 * bound never passes its upper bound; multipleOf is above 0; defaults,
 * examples and enum values have a JSON form (JsonValue). A broken keyword
 * fails here, with OA_3807 or OA_3808, not when a tool reads the document.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $book = Schema::object(
 *     ['id' => Schema::integer('int64'), 'title' => Schema::string()->withLength(1, 200)],
 *     required: ['id', 'title'],
 * );
 * $isbn = Schema::string()->withPattern('^97[89][0-9]{10}$')->nullable();
 *
 * assert($book->keywords['required'] === ['id', 'title']);
 * assert($isbn->keywords['type'] === ['string', 'null']);
 * assert(Schema::array(Schema::ref('Book'))->references() === ['Book']);
 * ```
 *
 * References: JSON Schema 2020-12 core §10 (applicators) and validation
 * §6–§7; OpenAPI Specification 3.1.2, Schema Object; ADR-001; ADR-002.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
final readonly class Schema
{
    private const string COMPONENT_NAME = '/\A[a-zA-Z0-9.\-_]+\z/';

    private const string COMPONENTS = '#/components/schemas/';

    /**
     * @param array{
     *     '$ref'?: non-empty-string,
     *     title?: non-empty-string,
     *     description?: non-empty-string,
     *     type?: non-empty-list<'array'|'boolean'|'integer'|'null'|'number'|'object'|'string'>,
     *     format?: non-empty-string,
     *     enum?: non-empty-list<scalar|null>,
     *     default?: scalar|array<array-key, mixed>|null,
     *     examples?: non-empty-list<mixed>,
     *     multipleOf?: int|float,
     *     minimum?: int|float,
     *     exclusiveMinimum?: int|float,
     *     maximum?: int|float,
     *     exclusiveMaximum?: int|float,
     *     minLength?: int,
     *     maxLength?: int,
     *     pattern?: non-empty-string,
     *     items?: Schema,
     *     minItems?: int,
     *     maxItems?: int,
     *     uniqueItems?: true,
     *     properties?: non-empty-array<array-key, Schema>,
     *     required?: non-empty-list<string>,
     *     additionalProperties?: bool|Schema,
     *     allOf?: non-empty-list<Schema>,
     *     anyOf?: non-empty-list<Schema>,
     *     oneOf?: non-empty-list<Schema>,
     *     deprecated?: true,
     *     readOnly?: true,
     *     writeOnly?: true
     * } $keywords
     */
    private function __construct(public array $keywords) {}

    /** The schema every value satisfies: {}. */
    public static function any(): self
    {
        return new self([]);
    }

    public static function string(?string $format = null): self
    {
        return self::typed('string', $format);
    }

    public static function integer(?string $format = null): self
    {
        return self::typed('integer', $format);
    }

    public static function number(?string $format = null): self
    {
        return self::typed('number', $format);
    }

    public static function boolean(): self
    {
        return new self(['type' => ['boolean']]);
    }

    public static function null(): self
    {
        return new self(['type' => ['null']]);
    }

    /** An array, of $items when given, of any values otherwise. */
    public static function array(?self $items = null): self
    {
        return new self($items === null ? ['type' => ['array']] : ['type' => ['array'], 'items' => $items]);
    }

    /**
     * An object with the given properties, in that order.
     *
     * @param array<array-key, Schema> $properties name => schema; PHP holds a name made of digits as an integer
     * @param list<string> $required names of $properties a value must carry
     *
     * @throws DocumentException when $required names a property $properties does not define
     */
    public static function object(array $properties = [], array $required = []): self
    {
        $schema = new self(['type' => ['object']]);

        foreach ($properties as $name => $property) {
            $schema = $schema->withProperty((string) $name, $property);
        }

        foreach ($required as $name) {
            if (!isset($properties[$name])) {
                throw InvalidSchemaException::requiredNotDefined($name);
            }

            $schema = $schema->withProperty(name: $name, schema: $properties[$name], required: true);
        }

        return $schema;
    }

    /**
     * A reference to the schema the document's components define under
     * $component: {"$ref": "#/components/schemas/<component>"}.
     *
     * @throws DocumentException when $component is not a component name
     */
    public static function ref(string $component): self
    {
        if (preg_match(self::COMPONENT_NAME, $component) !== 1) {
            throw InvalidComponentNameException::named($component);
        }

        return new self(['$ref' => self::COMPONENTS . $component]);
    }

    /**
     * The values a value must equal one of. The type follows from them when
     * they share one: strings give string, integers integer, integers and
     * floats number, booleans boolean.
     *
     * @param array<array-key, mixed> $values JSON scalars or null
     *
     * @throws DocumentException when $values is empty or holds a value that is not a JSON scalar
     */
    public static function enum(array $values): self
    {
        $scalars = JsonValue::scalars($values, 'enum');

        if ($scalars === []) {
            throw InvalidSchemaException::emptyEnum();
        }

        $type = self::typeOf($scalars);

        return new self($type === null ? ['enum' => $scalars] : ['type' => [$type], 'enum' => $scalars]);
    }

    /**
     * @throws DocumentException when no schema is given
     */
    public static function allOf(self ...$schemas): self
    {
        return new self(['allOf' => self::composed('allOf', $schemas)]);
    }

    /**
     * @throws DocumentException when no schema is given
     */
    public static function anyOf(self ...$schemas): self
    {
        return new self(['anyOf' => self::composed('anyOf', $schemas)]);
    }

    /**
     * @throws DocumentException when no schema is given
     */
    public static function oneOf(self ...$schemas): self
    {
        return new self(['oneOf' => self::composed('oneOf', $schemas)]);
    }

    /**
     * The same schema, also satisfied by null: "null" joins the type, null
     * joins the enum, and a reference or a composition becomes
     * anyOf [schema, {"type": "null"}]. The empty schema already accepts null.
     */
    public function nullable(): self
    {
        $keywords = $this->keywords;

        if (isset($keywords['enum']) && !in_array(null, $keywords['enum'], true)) {
            $keywords['enum'][] = null;
        }

        if (isset($keywords['type'])) {
            if (!in_array('null', $keywords['type'], true)) {
                $keywords['type'][] = 'null';
            }

            return new self($keywords);
        }

        return isset($keywords['enum']) || $keywords === [] ? new self($keywords) : self::anyOf($this, self::null());
    }

    public function withTitle(string $title): self
    {
        $keywords = $this->keywords;
        $keywords['title'] = self::text($title, 'title');

        return new self($keywords);
    }

    public function withDescription(string $description): self
    {
        $keywords = $this->keywords;
        $keywords['description'] = self::text($description, 'description');

        return new self($keywords);
    }

    public function withFormat(string $format): self
    {
        $keywords = $this->keywords;
        $keywords['format'] = self::text($format, 'format');

        return new self($keywords);
    }

    /**
     * @throws DocumentException when $value has no JSON form
     */
    public function withDefault(mixed $value): self
    {
        JsonValue::check($value, 'default');
        $keywords = $this->keywords;
        $keywords['default'] = $value;

        return new self($keywords);
    }

    /**
     * @throws DocumentException when an example has no JSON form
     */
    public function withExamples(mixed $example, mixed ...$more): self
    {
        $examples = [$example, ...array_values($more)];
        JsonValue::checkAll($examples, 'examples');
        $keywords = $this->keywords;
        $keywords['examples'] = $examples;

        return new self($keywords);
    }

    /**
     * An ECMA-262 regular expression, without delimiters, that a string
     * must match somewhere; anchor it with ^ and $ to match it whole.
     */
    public function withPattern(string $pattern): self
    {
        $keywords = $this->keywords;
        $keywords['pattern'] = self::text($pattern, 'pattern');

        return new self($keywords);
    }

    /**
     * The bounds of a string's length; a lower bound of 0, the default of
     * JSON Schema, is not written.
     *
     * @throws DocumentException when a length is negative or $max is below $min
     */
    public function withLength(int $min, ?int $max = null): self
    {
        [$min, $max] = self::range(keyword: 'minLength', min: $min, max: $max);
        $keywords = $this->keywords;
        unset($keywords['minLength'], $keywords['maxLength']);

        if ($min > 0) {
            $keywords['minLength'] = $min;
        }

        if ($max !== null) {
            $keywords['maxLength'] = $max;
        }

        return new self($keywords);
    }

    /**
     * The bounds of an array's size, and whether its items must differ; a
     * lower bound of 0, the default of JSON Schema, is not written.
     *
     * @throws DocumentException when a count is negative or $max is below $min
     */
    public function withItemCount(int $min, ?int $max = null, bool $unique = false): self
    {
        [$min, $max] = self::range(keyword: 'minItems', min: $min, max: $max);
        $keywords = $this->keywords;
        unset($keywords['minItems'], $keywords['maxItems'], $keywords['uniqueItems']);

        if ($min > 0) {
            $keywords['minItems'] = $min;
        }

        if ($max !== null) {
            $keywords['maxItems'] = $max;
        }

        if ($unique) {
            $keywords['uniqueItems'] = true;
        }

        return new self($keywords);
    }

    /**
     * The lowest value a number may take: minimum, or exclusiveMinimum when
     * $exclusive is true.
     *
     * @throws DocumentException when $value is not finite or passes the upper bound
     */
    public function withMinimum(int|float $value, bool $exclusive = false): self
    {
        $keywords = $this->keywords;
        unset($keywords['minimum'], $keywords['exclusiveMinimum']);

        if ($exclusive) {
            $keywords['exclusiveMinimum'] = self::finite($value, 'minimum');
        } else {
            $keywords['minimum'] = self::finite($value, 'minimum');
        }

        return self::bounded($keywords);
    }

    /**
     * The highest value a number may take: maximum, or exclusiveMaximum when
     * $exclusive is true.
     *
     * @throws DocumentException when $value is not finite or passes the lower bound
     */
    public function withMaximum(int|float $value, bool $exclusive = false): self
    {
        $keywords = $this->keywords;
        unset($keywords['maximum'], $keywords['exclusiveMaximum']);

        if ($exclusive) {
            $keywords['exclusiveMaximum'] = self::finite($value, 'maximum');
        } else {
            $keywords['maximum'] = self::finite($value, 'maximum');
        }

        return self::bounded($keywords);
    }

    /**
     * @throws DocumentException when $value is not above 0 or not finite
     */
    public function withMultipleOf(int|float $value): self
    {
        if (self::finite($value, 'multipleOf') <= 0) {
            throw InvalidSchemaException::multipleOfNotPositive();
        }

        $keywords = $this->keywords;
        $keywords['multipleOf'] = $value;

        return new self($keywords);
    }

    /**
     * The schema with $name among its properties, after those it has, or in
     * place of the one of that name; listed in required when $required is
     * true.
     */
    public function withProperty(string $name, self $schema, bool $required = false): self
    {
        $keywords = $this->keywords;
        $properties = $keywords['properties'] ?? [];
        $properties[$name] = $schema;
        $keywords['properties'] = $properties;
        $names = $keywords['required'] ?? [];

        if ($required && !in_array($name, $names, true)) {
            $names[] = $name;
            $keywords['required'] = $names;
        }

        return new self($keywords);
    }

    /** Whether, or with which schema, an object may carry properties it does not list. */
    public function withAdditionalProperties(bool|self $allowed): self
    {
        $keywords = $this->keywords;
        $keywords['additionalProperties'] = $allowed;

        return new self($keywords);
    }

    public function asDeprecated(): self
    {
        $keywords = $this->keywords;
        $keywords['deprecated'] = true;

        return new self($keywords);
    }

    public function asReadOnly(): self
    {
        $keywords = $this->keywords;
        $keywords['readOnly'] = true;

        return new self($keywords);
    }

    public function asWriteOnly(): self
    {
        $keywords = $this->keywords;
        $keywords['writeOnly'] = true;

        return new self($keywords);
    }

    /**
     * The names of the components this schema and the schemas inside it
     * refer to, in the order they appear; a name appears once for each
     * reference.
     *
     * @return list<string>
     */
    public function references(): array
    {
        $parts = [isset($this->keywords['$ref']) ? [substr($this->keywords['$ref'], strlen(self::COMPONENTS))] : []];

        foreach ($this->subschemas() as $schema) {
            $parts[] = $schema->references();
        }

        return array_merge(...$parts);
    }

    /**
     * @param 'integer'|'number'|'string' $type
     */
    private static function typed(string $type, ?string $format): self
    {
        return new self($format === null ? ['type' => [$type]] : ['type' => [$type], 'format' => self::text($format, 'format')]);
    }

    /**
     * @param non-empty-list<scalar|null> $values
     *
     * @return 'boolean'|'integer'|'number'|'string'|null
     */
    private static function typeOf(array $values): ?string
    {
        return match (true) {
            array_all($values, static fn(mixed $value): bool => is_string($value)) => 'string',
            array_all($values, static fn(mixed $value): bool => is_int($value)) => 'integer',
            array_all($values, static fn(mixed $value): bool => is_int($value) || is_float($value)) => 'number',
            array_all($values, static fn(mixed $value): bool => is_bool($value)) => 'boolean',
            default => null,
        };
    }

    /**
     * The schemas this one holds: items, properties, additionalProperties
     * and the composition keywords.
     *
     * @return list<Schema>
     */
    private function subschemas(): array
    {
        $keywords = $this->keywords;
        $additional = $keywords['additionalProperties'] ?? null;

        return [
            ...isset($keywords['items']) ? [$keywords['items']] : [],
            ...array_values($keywords['properties'] ?? []),
            ...$additional instanceof self ? [$additional] : [],
            ...$keywords['allOf'] ?? [],
            ...$keywords['anyOf'] ?? [],
            ...$keywords['oneOf'] ?? [],
        ];
    }

    /**
     * @param array<array-key, Schema> $schemas
     *
     * @return non-empty-list<Schema>
     *
     * @throws DocumentException when $schemas is empty
     */
    private static function composed(string $keyword, array $schemas): array
    {
        $schemas = array_values($schemas);

        if ($schemas === []) {
            throw InvalidSchemaException::emptyComposition($keyword);
        }

        return $schemas;
    }

    /**
     * @return non-empty-string
     *
     * @throws DocumentException when $value is empty
     */
    private static function text(string $value, string $keyword): string
    {
        if ($value === '') {
            throw InvalidSchemaException::emptyText($keyword);
        }

        return $value;
    }

    /**
     * @throws DocumentException when $value is NAN or infinite
     */
    private static function finite(int|float $value, string $keyword): int|float
    {
        if (is_float($value) && !is_finite($value)) {
            throw InvalidSchemaException::notFinite($keyword);
        }

        return $value;
    }

    /**
     * @return array{int, int|null}
     *
     * @throws DocumentException when $min is negative or $max is below $min
     */
    private static function range(string $keyword, int $min, ?int $max): array
    {
        if ($min < 0) {
            throw InvalidSchemaException::negative($keyword);
        }

        if ($max !== null && $max < $min) {
            throw InvalidSchemaException::lowerPastUpper($keyword);
        }

        return [$min, $max];
    }

    /**
     * @param array{
     *     '$ref'?: non-empty-string,
     *     title?: non-empty-string,
     *     description?: non-empty-string,
     *     type?: non-empty-list<'array'|'boolean'|'integer'|'null'|'number'|'object'|'string'>,
     *     format?: non-empty-string,
     *     enum?: non-empty-list<scalar|null>,
     *     default?: scalar|array<array-key, mixed>|null,
     *     examples?: non-empty-list<mixed>,
     *     multipleOf?: int|float,
     *     minimum?: int|float,
     *     exclusiveMinimum?: int|float,
     *     maximum?: int|float,
     *     exclusiveMaximum?: int|float,
     *     minLength?: int,
     *     maxLength?: int,
     *     pattern?: non-empty-string,
     *     items?: Schema,
     *     minItems?: int,
     *     maxItems?: int,
     *     uniqueItems?: true,
     *     properties?: non-empty-array<array-key, Schema>,
     *     required?: non-empty-list<string>,
     *     additionalProperties?: bool|Schema,
     *     allOf?: non-empty-list<Schema>,
     *     anyOf?: non-empty-list<Schema>,
     *     oneOf?: non-empty-list<Schema>,
     *     deprecated?: true,
     *     readOnly?: true,
     *     writeOnly?: true
     * } $keywords
     *
     * @throws DocumentException when the lower bound passes the upper one
     */
    private static function bounded(array $keywords): self
    {
        $lower = $keywords['minimum'] ?? $keywords['exclusiveMinimum'] ?? null;
        $upper = $keywords['maximum'] ?? $keywords['exclusiveMaximum'] ?? null;
        $exclusive = isset($keywords['exclusiveMinimum']) || isset($keywords['exclusiveMaximum']);

        if ($lower !== null && $upper !== null && ($lower <=> $upper) >= ($exclusive ? 0 : 1)) {
            throw InvalidSchemaException::minimumPastMaximum();
        }

        return new self($keywords);
    }
}
