<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: ComponentNameTakenException ───────────────────────────
// Two PHP types for one component name (code 3842).
// ─────────────────────────────────────────────────────────────────────

/**
 * A component name that two PHP types claim: two classes with one short
 * name, or a #[Component(name:)] that repeats another.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3842
 * (OaCode::ComponentNameTaken). Its private constructor fixes the code;
 * each named constructor states one rule. It implements SchemaException,
 * so a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\OpenApi\Exception\ComponentNameTakenException;
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * final class Item {}
 *
 * #[OA\Component(name: 'Item')]
 * final class InvoiceLine {}
 *
 * final class Order
 * {
 *     public Item $item;
 *     public InvoiceLine $line;
 * }
 *
 * try {
 *     new SchemaGenerator()->generate(Order::class);
 * } catch (ComponentNameTakenException $refused) {
 *     assert($refused->name === 'Item');
 *     assert($refused->errorCode === OaCode::ComponentNameTaken);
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
final class ComponentNameTakenException extends ConfigurationFailure implements SchemaException
{
    /** The component name both types claim. */
    public private(set) string $name = '';

    /** The PHP type that claimed the name first. */
    public private(set) string $owner = '';

    /** The PHP type that claims it again. */
    public private(set) string $type = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::ComponentNameTaken, message: $message);
    }

    public static function claimed(string $name, string $owner, string $type): self
    {
        $failure = new self('Component name ' . self::quote($name) . ' belongs to ' . self::quote($owner) . '; give ' . self::quote($type) . ' another one with #[Component(name: ...)].');
        $failure->name = $name;
        $failure->owner = $owner;
        $failure->type = $type;

        return $failure;
    }
}
