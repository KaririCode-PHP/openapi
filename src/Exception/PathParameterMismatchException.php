<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: PathParameterMismatchException ────────────────────────
// A path template and its path parameters that differ (code 3823).
// ─────────────────────────────────────────────────────────────────────

/**
 * A parameter that a path template names and an operation of the path does
 * not declare, or the reverse.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3823
 * (OaCode::PathParameterMismatch). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Exception\PathParameterMismatchException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'));
 *
 * try {
 *     $document->withOperation('/books/{id}', OperationMethod::Get, new Operation());
 * } catch (PathParameterMismatchException $refused) {
 *     assert($refused->parameter === 'id');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Path Templating and Parameter
 * Object (in: path); KaririCode Specification 4.8.1 §8.4; ADR-006,
 * ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-templating
 *
 * @api
 */
final class PathParameterMismatchException extends ConfigurationFailure implements DocumentException
{
    /** The path of the operation. */
    public private(set) string $path = '';

    /** The name of the parameter on one side only. */
    public private(set) string $parameter = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::PathParameterMismatch, message: $message);
    }

    public static function undeclared(string $path, string $parameter): self
    {
        $failure = new self('Path ' . self::quote($path) . ' names the parameter ' . self::quote($parameter) . ' in its template, and an operation of it declares no path parameter of that name.');
        $failure->path = $path;
        $failure->parameter = $parameter;

        return $failure;
    }

    public static function notInTemplate(string $path, string $parameter): self
    {
        $failure = new self('Path ' . self::quote($path) . ' has an operation that declares the path parameter ' . self::quote($parameter) . ', which its template does not name.');
        $failure->path = $path;
        $failure->parameter = $parameter;

        return $failure;
    }
}
