<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: UnresolvedReferenceException ──────────────────────────
// A schema reference to nothing (code 3826).
// ─────────────────────────────────────────────────────────────────────

/**
 * A $ref to a schema that the components of the document do not define,
 * found when the document is written.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3826
 * (OaCode::UnresolvedReference). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\UnresolvedReferenceException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withSchema('Page', Schema::array(Schema::ref('Book')));
 *
 * try {
 *     new JsonWriter()->write($document);
 * } catch (UnresolvedReferenceException $refused) {
 *     assert($refused->name === 'Book');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Schema Object; JSON Schema
 * 2020-12 Core §8.2.3.1 ($ref); KaririCode Specification 4.8.1 §8.4;
 * ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#schema-object
 *
 * @api
 */
final class UnresolvedReferenceException extends ConfigurationFailure implements DocumentException
{
    /** The component name the reference names. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::UnresolvedReference, message: $message);
    }

    public static function named(string $name): self
    {
        $failure = new self('Schema reference ' . self::quote($name) . ' names no schema in components.');
        $failure->name = $name;

        return $failure;
    }
}
