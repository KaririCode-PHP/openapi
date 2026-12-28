<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: EmptyTextException ────────────────────────────────────
// A text of an object of the model left empty (code 3800).
// ─────────────────────────────────────────────────────────────────────

/**
 * A required text of an object of the model, or an optional one that is
 * given, left empty: OpenAPI tools would show a blank.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3800
 * (OaCode::EmptyText). Its private constructor fixes the code; each named
 * constructor states one rule. It implements DocumentException, so a catch
 * of that name takes it with the other failures of its block.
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
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Exception\EmptyTextException;
 *
 * try {
 *     new Info('', '1.0.0');
 * } catch (EmptyTextException $refused) {
 *     assert($refused->object === 'Info' && $refused->field === 'title');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2 (the REQUIRED fields of each
 * object); ADR-001; KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#info-object
 *
 * @api
 */
final class EmptyTextException extends ConfigurationFailure implements DocumentException
{
    /** The object of the model, as OpenAPI names it: Info, Operation, Parameter, … */
    public private(set) string $object = '';

    /** The field of that object, as OpenAPI names it: title, summary, name, … */
    public private(set) string $field = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::EmptyText, message: $message);
    }

    public static function in(string $object, string $field): self
    {
        $failure = new self($object . ' needs a non-empty ' . $field . '.');
        $failure->object = $object;
        $failure->field = $field;

        return $failure;
    }
}
