<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidParameterException ─────────────────────────────
// A parameter out of its rules (code 3805).
// ─────────────────────────────────────────────────────────────────────

/**
 * A parameter that OpenAPI does not allow: a path parameter that is not
 * required.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3805
 * (OaCode::InvalidParameter). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Enum\ParameterLocation;
 * use KaririCode\OpenApi\Exception\InvalidParameterException;
 *
 * try {
 *     new Parameter('id', ParameterLocation::Path, Schema::integer(), required: false);
 * } catch (InvalidParameterException $refused) {
 *     assert($refused->name === 'id');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Parameter Object (the field
 * required); KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#parameter-object
 *
 * @api
 */
final class InvalidParameterException extends ConfigurationFailure implements DocumentException
{
    /** The name of the parameter. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidParameter, message: $message);
    }

    public static function pathParameterNotRequired(string $name): self
    {
        $failure = new self('Path parameter ' . self::quote($name) . ' must be required: a path template always fills it.');
        $failure->name = $name;

        return $failure;
    }
}
