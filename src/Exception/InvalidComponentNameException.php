<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidComponentNameException ─────────────────────────
// A component name out of its pattern (code 3801).
// ─────────────────────────────────────────────────────────────────────

/**
 * A name of a schema or a security scheme in components, or of a schema
 * reference, outside the pattern OpenAPI gives component names.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3801
 * (OaCode::InvalidComponentName). Its private constructor fixes the code;
 * each named constructor states one rule. It implements DocumentException,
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
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Exception\InvalidComponentNameException;
 *
 * try {
 *     Schema::ref('Book List');
 * } catch (InvalidComponentNameException $refused) {
 *     assert($refused->name === 'Book List');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Components Object; ADR-001;
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#components-object
 *
 * @api
 */
final class InvalidComponentNameException extends ConfigurationFailure implements DocumentException
{
    /** The component name as the code wrote it. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidComponentName, message: $message);
    }

    public static function named(string $name): self
    {
        $failure = new self('Component name ' . self::quote($name) . ' must match ^[a-zA-Z0-9.\\-_]+$.');
        $failure->name = $name;

        return $failure;
    }
}
