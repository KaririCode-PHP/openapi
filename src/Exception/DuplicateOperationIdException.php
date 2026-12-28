<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: DuplicateOperationIdException ─────────────────────────
// An operationId used by two operations (code 3821).
// ─────────────────────────────────────────────────────────────────────

/**
 * An operationId that two operations of the document share, which OpenAPI
 * requires to be unique.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3821
 * (OaCode::DuplicateOperationId). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Exception\DuplicateOperationIdException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withOperation('/books', OperationMethod::Get, new Operation(operationId: 'list'));
 *
 * try {
 *     $document->withOperation('/authors', OperationMethod::Get, new Operation(operationId: 'list'));
 * } catch (DuplicateOperationIdException $refused) {
 *     assert($refused->operationId === 'list');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Operation Object (the field
 * operationId); KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#operation-object
 *
 * @api
 */
final class DuplicateOperationIdException extends ConfigurationFailure implements DocumentException
{
    /** The operationId the two operations share. */
    public private(set) string $operationId = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::DuplicateOperationId, message: $message);
    }

    public static function named(string $operationId): self
    {
        $failure = new self('operationId ' . self::quote($operationId) . ' is used by two operations; it must be unique in the document.');
        $failure->operationId = $operationId;

        return $failure;
    }
}
