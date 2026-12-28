<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: InvalidLicenseException ───────────────────────────────
// A license with an identifier and a URL (code 3809).
// ─────────────────────────────────────────────────────────────────────

/**
 * A license that sets both an SPDX identifier and a URL, which OpenAPI
 * makes mutually exclusive.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3809
 * (OaCode::InvalidLicense). Its private constructor fixes the code; each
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
 * use KaririCode\OpenApi\Core\Model\License;
 * use KaririCode\OpenApi\Exception\InvalidLicenseException;
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * try {
 *     new License('MIT', identifier: 'MIT', url: 'https://opensource.org/license/mit');
 * } catch (InvalidLicenseException $refused) {
 *     assert($refused->errorCode === OaCode::InvalidLicense);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, License Object; KaririCode
 * Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#license-object
 *
 * @api
 */
final class InvalidLicenseException extends ConfigurationFailure implements DocumentException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::InvalidLicense, message: $message);
    }

    public static function identifierAndUrl(): self
    {
        return new self('A license sets an SPDX identifier or a URL, not both.');
    }
}
