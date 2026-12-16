<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;

/**
 * Leaves something out of the document: a route handler, every route of
 * a controller class, or a public property of a class SchemaGenerator
 * reads. Health checks, internal callbacks and fields a serializer drops
 * are the usual cases.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     #[OA\Undocumented]
 *     public function health(): string
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#paths-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::TARGET_PROPERTY)]
final readonly class Undocumented {}
