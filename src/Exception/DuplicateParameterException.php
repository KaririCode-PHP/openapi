<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;
use KaririCode\OpenApi\Enum\ParameterLocation;

// ── Exception: DuplicateParameterException ───────────────────────────
// Two parameters with one location and name (code 3824).
// ─────────────────────────────────────────────────────────────────────

/**
 * Two parameters of an operation that share a location and a name, which
 * OpenAPI requires to be unique.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3824
 * (OaCode::DuplicateParameter). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Exception\DuplicateParameterException;
 *
 * $page = Parameter::query('page', Schema::integer());
 *
 * try {
 *     new Operation(parameters: [$page, $page]);
 * } catch (DuplicateParameterException $refused) {
 *     assert($refused->name === 'page');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Operation Object (the field
 * parameters); KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#operation-object
 *
 * @api
 */
final class DuplicateParameterException extends ConfigurationFailure implements DocumentException
{
    /** The name both parameters share. */
    public private(set) string $name = '';

    /** The location both parameters share. */
    public private(set) ?ParameterLocation $location = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::DuplicateParameter, message: $message);
    }

    public static function named(string $name, ParameterLocation $location): self
    {
        $failure = new self('Parameter ' . self::quote($name) . ' in ' . $location->value . ' is listed twice.');
        $failure->name = $name;
        $failure->location = $location;

        return $failure;
    }
}
