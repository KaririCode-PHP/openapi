<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: ComponentConflictException ────────────────────────────
// A name with two definitions (code 3825).
// ─────────────────────────────────────────────────────────────────────

/**
 * A schema or a security scheme of the components, or a tag, defined twice
 * under one name with different contents.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3825
 * (OaCode::ComponentConflict). Its private constructor fixes the code;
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
 *     $document->withSchema('Book', $one)->withSchema('Book', $other);   // ComponentConflictException OA_3825
 *
 * References: OpenAPI Specification 3.1.2, Components Object and Tag
 * Object; KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#components-object
 *
 * @api
 */
final class ComponentConflictException extends ConfigurationFailure implements DocumentException
{
    /** The name the two definitions share. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::ComponentConflict, message: $message);
    }

    public static function schemaDefinedTwice(string $name): self
    {
        $failure = new self('Schema ' . self::quote($name) . ' is defined twice; a name holds one definition.');
        $failure->name = $name;

        return $failure;
    }

    public static function securitySchemeDefinedTwice(string $name): self
    {
        $failure = new self('Security scheme ' . self::quote($name) . ' is defined twice; a name holds one definition.');
        $failure->name = $name;

        return $failure;
    }

    public static function tagDefinedTwice(string $name): self
    {
        $failure = new self('Tag ' . self::quote($name) . ' is defined twice; a name holds one definition.');
        $failure->name = $name;

        return $failure;
    }
}
