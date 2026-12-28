<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidSchemaException ────────────────────────────────
// A schema keyword out of its rule (code 3807).
// ─────────────────────────────────────────────────────────────────────

/**
 * A keyword of a schema outside the rule JSON Schema 2020-12 gives it: an
 * empty enum, text or composition, a number that is not finite, a negative
 * length, a lower bound past the upper one, a required property that
 * properties does not define.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3807
 * (OaCode::InvalidSchema). Its private constructor fixes the code; each
 * named constructor states one rule. It implements DocumentException, so a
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
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Exception\InvalidSchemaException;
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * try {
 *     Schema::string()->withLength(min: -1);
 * } catch (InvalidSchemaException $refused) {
 *     assert($refused->errorCode === OaCode::InvalidSchema);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: JSON Schema 2020-12 Validation §6 and §9; ADR-002;
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
final class InvalidSchemaException extends ConfigurationFailure implements DocumentException
{
    /** The JSON Schema keyword at fault, as JSON Schema names it. */
    public private(set) string $keyword = '';

    /** The property that required names and properties does not define; empty for the other rules. */
    public private(set) string $property = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidSchema, message: $message);
    }

    public static function requiredNotDefined(string $property): self
    {
        $failure = new self('Schema keyword required names ' . self::quote($property) . ', which properties does not define.');
        $failure->keyword = 'required';
        $failure->property = $property;

        return $failure;
    }

    public static function emptyEnum(): self
    {
        $failure = new self('Schema keyword enum needs at least one value.');
        $failure->keyword = 'enum';

        return $failure;
    }

    public static function emptyComposition(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' needs at least one schema.');
        $failure->keyword = $keyword;

        return $failure;
    }

    public static function emptyText(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' needs a non-empty text.');
        $failure->keyword = $keyword;

        return $failure;
    }

    public static function notFinite(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' must be a finite number.');
        $failure->keyword = $keyword;

        return $failure;
    }

    public static function multipleOfNotPositive(): self
    {
        $failure = new self('Schema keyword multipleOf must be above 0.');
        $failure->keyword = 'multipleOf';

        return $failure;
    }

    public static function negative(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' must be 0 or more.');
        $failure->keyword = $keyword;

        return $failure;
    }

    public static function lowerPastUpper(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' must not pass the upper bound.');
        $failure->keyword = $keyword;

        return $failure;
    }

    public static function minimumPastMaximum(): self
    {
        $failure = new self('Schema keyword minimum must not pass the maximum.');
        $failure->keyword = 'minimum';

        return $failure;
    }
}
