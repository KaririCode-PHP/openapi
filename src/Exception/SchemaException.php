<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

// ── Exception: SchemaException ───────────────────────────────────────
// A PHP type with no JSON Schema (codes 3840–3843).
// ─────────────────────────────────────────────────────────────────────

/**
 * A PHP type that has no JSON Schema: a type that is neither built in nor
 * loaded, a type JSON cannot carry, two types for one component name, or
 * #[Property(items:)] on a property that is not an array. Thrown while
 * SchemaGenerator reads the types, before any document is written.
 *
 * Implemented by the final failures ComponentNameTakenException (OA_3842),
 * ItemsOnNonArrayException (OA_3843), UnknownTypeException (OA_3840),
 * UnsupportedTypeException (OA_3841). Since 3.0.0 it is an interface: each
 * failure is its own final class (ADR-007), and a catch of this name keeps
 * working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
 * use KaririCode\OpenApi\Exception\OaCode;
 * use KaririCode\OpenApi\Exception\SchemaException;
 *
 * try {
 *     new SchemaGenerator()->generate('Invoice');   // no such class
 * } catch (SchemaException $refused) {
 *     assert($refused->errorCode === OaCode::UnknownType);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-validation
 *
 * @api
 */
interface SchemaException extends OpenApiException {}
