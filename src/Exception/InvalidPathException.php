<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidPathException ──────────────────────────────────
// A path that is no path template (code 3802).
// ─────────────────────────────────────────────────────────────────────

/**
 * A path of the document that does not start with "/", holds a brace
 * outside a parameter, or names one parameter twice.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3802
 * (OaCode::InvalidPath). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 * use KaririCode\OpenApi\Exception\InvalidPathException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'));
 *
 * try {
 *     $document->withOperation('books', OperationMethod::Get, new Operation());
 * } catch (InvalidPathException $refused) {
 *     assert($refused->path === 'books');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Paths Object and Path
 * Templating; ADR-001; KaririCode Specification 4.8.1 §8.4; ADR-006,
 * ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-templating
 *
 * @api
 */
final class InvalidPathException extends ConfigurationFailure implements DocumentException
{
    /** The path as the code wrote it. */
    public private(set) string $path = '';

    /** The parameter the template names twice; empty for a path that is no template. */
    public private(set) string $parameter = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidPath, message: $message);
    }

    public static function notATemplate(string $path): self
    {
        $failure = new self('Path ' . self::quote($path) . ' must start with "/" and write each parameter as {name}, with no other "{" or "}".');
        $failure->path = $path;

        return $failure;
    }

    public static function parameterNamedTwice(string $path, string $parameter): self
    {
        $failure = new self('Path ' . self::quote($path) . ' names the parameter ' . self::quote($parameter) . ' twice.');
        $failure->path = $path;
        $failure->parameter = $parameter;

        return $failure;
    }
}
