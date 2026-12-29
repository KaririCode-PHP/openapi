<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidStatusCodeException ────────────────────────────
// A response key that is no status code (code 3803).
// ─────────────────────────────────────────────────────────────────────

/**
 * A key of the responses of an operation that is neither a status code
 * from 100 to 599, a range from 1XX to 5XX, nor default.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3803
 * (OaCode::InvalidStatusCode). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Exception\InvalidStatusCodeException;
 *
 * try {
 *     new Operation(responses: [600 => new Response('Out of range')]);
 * } catch (InvalidStatusCodeException $refused) {
 *     assert($refused->key === '600');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Responses Object; RFC 9110 §15;
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#responses-object
 *
 * @api
 */
final class InvalidStatusCodeException extends ConfigurationFailure implements DocumentException
{
    /** The response key as the code wrote it. */
    public private(set) string $key = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidStatusCode, message: $message);
    }

    public static function forKey(string $key): self
    {
        $failure = new self('Response key ' . self::quote($key) . ' must be a status code from 100 to 599, a range from 1XX to 5XX, or default.');
        $failure->key = $key;

        return $failure;
    }
}
