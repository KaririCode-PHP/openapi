<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: UnknownSecuritySchemeException ────────────────────────
// A security requirement to nothing (code 3827).
// ─────────────────────────────────────────────────────────────────────

/**
 * A security requirement that names a security scheme the components of
 * the document do not define, found when the document is written.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3827
 * (OaCode::UnknownSecurityScheme). Its private constructor fixes the code;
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
 * use KaririCode\OpenApi\Core\Model\SecurityRequirement;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\UnknownSecuritySchemeException;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withSecurity(new SecurityRequirement(['bearer' => []]));
 *
 * try {
 *     new JsonWriter()->write($document);
 * } catch (UnknownSecuritySchemeException $refused) {
 *     assert($refused->name === 'bearer');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Security Requirement Object;
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#security-requirement-object
 *
 * @api
 */
final class UnknownSecuritySchemeException extends ConfigurationFailure implements DocumentException
{
    /** The scheme name the requirement names. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::UnknownSecurityScheme, message: $message);
    }

    public static function named(string $name): self
    {
        $failure = new self('Security requirement ' . self::quote($name) . ' names no security scheme in components.');
        $failure->name = $name;

        return $failure;
    }
}
