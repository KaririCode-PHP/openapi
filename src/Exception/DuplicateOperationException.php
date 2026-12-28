<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;
use KaririCode\OpenApi\Enum\OperationMethod;

// ── Exception: DuplicateOperationException ───────────────────────────
// A second operation for one path and method (code 3820).
// ─────────────────────────────────────────────────────────────────────

/**
 * An operation added to a path that already has one for the method.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3820
 * (OaCode::DuplicateOperation). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 * use KaririCode\OpenApi\Exception\DuplicateOperationException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withOperation('/books', OperationMethod::Get, new Operation(summary: 'All books'));
 *
 * try {
 *     $document->withOperation('/books', OperationMethod::Get, new Operation());
 * } catch (DuplicateOperationException $refused) {
 *     assert($refused->method === OperationMethod::Get);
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
final class DuplicateOperationException extends ConfigurationFailure implements DocumentException
{
    /** The path of the operations. */
    public private(set) string $path = '';

    /** The method both operations claim. */
    public private(set) ?OperationMethod $method = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::DuplicateOperation, message: $message);
    }

    public static function on(string $path, OperationMethod $method): self
    {
        $failure = new self('Path ' . self::quote($path) . ' already has a ' . $method->value . ' operation.');
        $failure->path = $path;
        $failure->method = $method;

        return $failure;
    }
}
