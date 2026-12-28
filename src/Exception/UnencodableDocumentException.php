<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use JsonException;
use KaririCode\Exception\ConfigurationException as ConfigurationFailure;
use Throwable;

// ── Exception: UnencodableDocumentException ──────────────────────────
// A document JSON cannot write (code 3828).
// ─────────────────────────────────────────────────────────────────────

/**
 * A document that json_encode() refuses, such as one with a text that is
 * not UTF-8; the previous exception is the JsonException, and its code is
 * kept.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3828
 * (OaCode::Unencodable). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\UnencodableDocumentException;
 *
 * $document = new Document(new Info("Caf\xE9 API", '1.0.0'));   // Latin-1, not UTF-8
 *
 * try {
 *     new JsonWriter()->write($document);
 * } catch (UnencodableDocumentException $refused) {
 *     assert($refused->jsonError === JSON_ERROR_UTF8);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: RFC 8259 §8.1; ADR-001; KaririCode Specification 4.8.1 §8.4;
 * ADR-006, ADR-007.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8259#section-8.1
 *
 * @api
 */
final class UnencodableDocumentException extends ConfigurationFailure implements DocumentException
{
    /** The JSON_ERROR_* code of the JsonException, such as JSON_ERROR_UTF8. */
    public private(set) int $jsonError = 0;

    private function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: OaCode::Unencodable, message: $message, previous: $previous);
    }

    public static function from(JsonException $previous): self
    {
        $failure = new self('The document cannot be written as JSON, such as for a text that is not UTF-8; the previous exception names the JSON error.', $previous);
        $failure->jsonError = $previous->getCode();

        return $failure;
    }
}
