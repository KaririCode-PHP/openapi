<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidMediaTypeException ─────────────────────────────
// A content key that is no media type (code 3804).
// ─────────────────────────────────────────────────────────────────────

/**
 * A key of a content map that does not read type/subtype, with "*" for
 * either part and parameters after ";".
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3804
 * (OaCode::InvalidMediaType). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Model\MediaType;
 * use KaririCode\OpenApi\Core\Model\RequestBody;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Exception\InvalidMediaTypeException;
 *
 * try {
 *     new RequestBody(['json' => new MediaType(Schema::string())]);
 * } catch (InvalidMediaTypeException $refused) {
 *     assert($refused->mediaType === 'json');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Media Type Object; RFC 6838
 * §4.2; KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#media-type-object
 *
 * @api
 */
final class InvalidMediaTypeException extends ConfigurationFailure implements DocumentException
{
    /** The content key as the code wrote it. */
    public private(set) string $mediaType = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidMediaType, message: $message);
    }

    public static function named(string $mediaType): self
    {
        $failure = new self('Media type ' . self::quote($mediaType) . ' must read type/subtype, such as application/json.');
        $failure->mediaType = $mediaType;

        return $failure;
    }
}
