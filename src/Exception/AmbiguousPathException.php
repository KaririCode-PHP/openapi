<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: AmbiguousPathException ────────────────────────────────
// Two paths that differ only in parameter names (code 3822).
// ─────────────────────────────────────────────────────────────────────

/**
 * Two paths whose templates differ only in the names of their parameters,
 * which OpenAPI reads as one path.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3822
 * (OaCode::AmbiguousPath). Its private constructor fixes the code; each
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
 *     $document->withOperation('/a/{y}', OperationMethod::Get, $operation);   // with /a/{x}: AmbiguousPathException OA_3822
 *
 * References: OpenAPI Specification 3.1.2, Paths Object (Path Templating
 * Matching); KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#paths-object
 *
 * @api
 */
final class AmbiguousPathException extends ConfigurationFailure implements DocumentException
{
    /** The path the document held first. */
    public private(set) string $path = '';

    /** The path that clashes with it. */
    public private(set) string $other = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::AmbiguousPath, message: $message);
    }

    public static function between(string $path, string $other): self
    {
        $failure = new self('Paths ' . self::quote($path) . ' and ' . self::quote($other) . ' differ only in parameter names, so OpenAPI reads them as one path.');
        $failure->path = $path;
        $failure->other = $other;

        return $failure;
    }
}
