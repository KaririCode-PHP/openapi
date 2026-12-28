<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Enum;

/**
 * The HTTP methods a Path Item Object of OpenAPI 3.1 can describe, backed
 * by the lowercase field name the document uses. Cases are in the order
 * the specification lists the fields, which is the order JsonWriter
 * writes them in.
 *
 * Preconditions: none; tryFromHttp() takes a method name in any case and
 * answers null for a method OpenAPI 3.1 cannot describe, such as QUERY or
 * a gRPC call.
 *
 * Thread-safety: enum cases are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Enum\OperationMethod;
 *
 * assert(OperationMethod::tryFromHttp('GET') === OperationMethod::Get);
 * assert(OperationMethod::Get->value === 'get');
 * assert(OperationMethod::tryFromHttp('UNARY') === null);
 * ```
 *
 * References: OpenAPI Specification 3.1.2 §4.8.9 (Path Item Object);
 * RFC 9110 §9 (methods).
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#path-item-object
 *
 * @api
 */
enum OperationMethod: string
{
    case Get = 'get';
    case Put = 'put';
    case Post = 'post';
    case Delete = 'delete';
    case Options = 'options';
    case Head = 'head';
    case Patch = 'patch';
    case Trace = 'trace';

    public static function tryFromHttp(string $method): ?self
    {
        return self::tryFrom(strtolower($method));
    }
}
