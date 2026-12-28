<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidJsonValueException ─────────────────────────────
// A value JSON cannot carry (code 3808).
// ─────────────────────────────────────────────────────────────────────

/**
 * A default, an example or an enum value of a schema that JSON cannot
 * carry: something other than null, a boolean, a finite number, a string
 * or an array of them.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3808
 * (OaCode::InvalidJsonValue). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Exception\InvalidJsonValueException;
 *
 * try {
 *     Schema::number()->withDefault(NAN);
 * } catch (InvalidJsonValueException $refused) {
 *     assert($refused->keyword === 'default');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 8259 §3 and §6; JSON Schema 2020-12 Validation §6.1.2
 * (enum) and §9 (default, examples); KaririCode Specification 4.8.1 §8.4;
 * ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8259#section-3
 *
 * @api
 */
final class InvalidJsonValueException extends ConfigurationFailure implements DocumentException
{
    /** The JSON Schema keyword that holds the value: enum, default or examples. */
    public private(set) string $keyword = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidJsonValue, message: $message);
    }

    public static function inKeyword(string $keyword): self
    {
        $failure = new self('Schema keyword ' . $keyword . ' holds a value JSON cannot carry: only null, booleans, finite numbers, strings and arrays of them.');
        $failure->keyword = $keyword;

        return $failure;
    }
}
