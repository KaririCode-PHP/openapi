<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Enum;

/**
 * Where a parameter travels in a request, backed by the value of the
 * Parameter Object's `in` field. An API key of a security scheme uses the
 * same values, except `path`.
 *
 * Preconditions: none.
 *
 * Thread-safety: enum cases are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Enum\ParameterLocation;
 *
 * $page = new Parameter('page', ParameterLocation::Query, Schema::integer());
 *
 * assert($page->in->value === 'query');
 * ```
 *
 * References: OpenAPI Specification 3.1.2 §4.8.12.1 (parameter locations).
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#parameter-locations
 *
 * @api
 */
enum ParameterLocation: string
{
    case Path = 'path';
    case Query = 'query';
    case Header = 'header';
    case Cookie = 'cookie';
}
