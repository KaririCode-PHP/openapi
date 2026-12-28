<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: UnsupportedTypeException ──────────────────────────────
// A type JSON cannot carry (code 3841).
// ─────────────────────────────────────────────────────────────────────

/**
 * A type with no JSON Schema: code (callable, void, never, a closure), an
 * iterable, an object of no named class, an interface, a pure enum or an
 * intersection.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3841
 * (OaCode::UnsupportedType). Its private constructor fixes the code; each
 * named constructor states one rule. It implements SchemaException, so a
 * catch of that name takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value it was given (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 * use KaririCode\OpenApi\Exception\OaCode;
 * use KaririCode\OpenApi\Exception\UnsupportedTypeException;
 *
 * try {
 *     new SchemaGenerator()->generate(Closure::class);
 * } catch (UnsupportedTypeException $refused) {
 *     assert($refused->errorCode === OaCode::UnsupportedType);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: JSON Schema 2020-12 (validation vocabulary); ADR-002;
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
final class UnsupportedTypeException extends ConfigurationFailure implements SchemaException
{
    /** The type asked for, or Class::$property for the type of a property. */
    public private(set) string $where = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::UnsupportedType, message: $message);
    }

    /** For callable, void and never. */
    public static function forCode(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: it is code, not data.');
        $failure->where = $where;

        return $failure;
    }

    public static function forClosure(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: a closure is code, not data.');
        $failure->where = $where;

        return $failure;
    }

    /** For iterable and a Generator. */
    public static function forIterable(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: an iterable may be a generator, which yields its values once.');
        $failure->where = $where;

        return $failure;
    }

    /** For the type object. */
    public static function forObject(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: an object of no named class has no properties to read.');
        $failure->where = $where;

        return $failure;
    }

    public static function forInterface(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: an interface names no properties to read.');
        $failure->where = $where;

        return $failure;
    }

    public static function forPureEnum(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: a pure enum has no value JSON can carry; give it a backing type.');
        $failure->where = $where;

        return $failure;
    }

    public static function forIntersection(string $where): self
    {
        $failure = new self(self::quote($where) . ' has no JSON Schema: an intersection type names no single shape.');
        $failure->where = $where;

        return $failure;
    }
}
