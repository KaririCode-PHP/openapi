<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidMethodException ────────────────────────────────
// A path item key that is no OpenAPI method (code 3810).
// ─────────────────────────────────────────────────────────────────────

/**
 * A key of the operations of a path item that is not one of the eight
 * methods OpenAPI names, in lowercase.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3810
 * (OaCode::InvalidMethod). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\PathItem;
 * use KaririCode\OpenApi\Exception\InvalidMethodException;
 *
 * try {
 *     new PathItem(['GET' => new Operation()]);   // the keys are lowercase
 * } catch (InvalidMethodException $refused) {
 *     assert($refused->method === 'GET');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Path Item Object; KaririCode
 * Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-item-object
 *
 * @api
 */
final class InvalidMethodException extends ConfigurationFailure implements DocumentException
{
    /** The operation key as the code wrote it. */
    public private(set) string $method = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidMethod, message: $message);
    }

    public static function named(string $method): self
    {
        $failure = new self('Operation key ' . self::quote($method) . ' is not an OpenAPI method: get, put, post, delete, options, head, patch or trace.');
        $failure->method = $method;

        return $failure;
    }
}
