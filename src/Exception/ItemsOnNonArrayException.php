<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: ItemsOnNonArrayException ──────────────────────────────
// Items declared on a property that is not an array (code 3843).
// ─────────────────────────────────────────────────────────────────────

/**
 * A #[Property(items:)] on a property whose type is not array.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3843
 * (OaCode::ItemsOnNonArray). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 * use KaririCode\OpenApi\Enum\ScalarType;
 * use KaririCode\OpenApi\Exception\ItemsOnNonArrayException;
 *
 * final class Book
 * {
 *     #[OA\Property(items: ScalarType::String)]
 *     public string $authors;
 * }
 *
 * try {
 *     new SchemaGenerator()->generate(Book::class);
 * } catch (ItemsOnNonArrayException $refused) {
 *     assert($refused->property === 'Book::$authors');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: ADR-002; KaririCode Specification 4.8.1 §8.4; ADR-006,
 * ADR-007.
 *
 * @see https://github.com/KaririCode-PHP/openapi/blob/main/docs/adr/ADR-002-schemas-from-php-types.md
 *
 * @api
 */
final class ItemsOnNonArrayException extends ConfigurationFailure implements SchemaException
{
    /** The property as Class::$property. */
    public private(set) string $property = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::ItemsOnNonArray, message: $message);
    }

    public static function onProperty(string $property): self
    {
        $failure = new self('Property ' . self::quote($property) . ' declares items but is not an array.');
        $failure->property = $property;

        return $failure;
    }
}
