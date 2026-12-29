<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: UnknownTypeException ──────────────────────────────────
// A type that is neither built in nor loaded (code 3840).
// ─────────────────────────────────────────────────────────────────────

/**
 * A type named to SchemaGenerator, or by a property, that is neither a PHP
 * built-in type nor a loaded class or enum.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3840
 * (OaCode::UnknownType). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Exception\UnknownTypeException;
 *
 * try {
 *     new SchemaGenerator()->generate('Invoice');
 * } catch (UnknownTypeException $refused) {
 *     assert($refused->type === 'Invoice');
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
final class UnknownTypeException extends ConfigurationFailure implements SchemaException
{
    /** The type as the code or the property named it. */
    public private(set) string $type = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::UnknownType, message: $message);
    }

    public static function named(string $type): self
    {
        $failure = new self('Type ' . self::quote($type) . ' is neither a PHP built-in type nor a loaded class or enum.');
        $failure->type = $type;

        return $failure;
    }
}
