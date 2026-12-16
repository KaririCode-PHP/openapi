<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

/**
 * Marks every exception kariricode/openapi throws, so a build script can
 * catch the package's failures in one clause and read their code.
 *
 * Preconditions: implemented only by this package's exceptions; each
 * carries an OaCode.
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $json = new JsonWriter()->write($document);
 *     } catch (OpenApiException $e) {
 *         fwrite(STDERR, $e->getMessage());   // "[OA_3826] Schema reference ..."
 *     }
 *
 * References: kariricode/exception ErrorCode; ADR-006.
 *
 * @see https://github.com/KaririCode-PHP/exception
 *
 * @api
 */
interface OpenApiException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
