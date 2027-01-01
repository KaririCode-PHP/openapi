<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use Override;

/**
 * The error codes of kariricode/openapi: block 3800–3899 of the ecosystem
 * registry under the prefix OA, so a log line that starts with
 * `[OA_3821]` names this package and one failure. The layout follows what
 * failed:
 *
 *     3800–3819  an object of the model ......... DocumentException
 *     3820–3839  the document as a whole ........ DocumentException
 *     3840–3859  a schema from a PHP type ....... SchemaException
 *     3860–3899  unused
 *
 * Every code belongs to the Configuration family of kariricode/exception:
 * the document is written by the application's developers, and a broken
 * one fails when it is built, before any request reads it (ADR-006). Each
 * code has its own final class (ADR-007); DocumentException and
 * SchemaException are the interfaces of their blocks.
 *
 * Preconditions: a code is stable API (registry rule 4). A case is never
 * renumbered and a retired value is never reused.
 *
 * Thread-safety: enum cases are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * assert(OaCode::DuplicateOperation->value === 3820);
 * assert(OaCode::prefix() === 'OA');
 * assert(OaCode::block()->first === 3800);
 * ```
 *
 * References: kariricode/exception ErrorCode and CODE-BLOCKS.md; KaririCode
 * Specification 4.8.1 §8.4; ADR-006; ADR-007 (one final class per code).
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
enum OaCode: int implements ErrorCode
{
    case EmptyText = 3800;
    case InvalidComponentName = 3801;
    case InvalidPath = 3802;
    case InvalidStatusCode = 3803;
    case InvalidMediaType = 3804;
    case InvalidParameter = 3805;
    case InvalidSecurityScheme = 3806;
    case InvalidSchema = 3807;
    case InvalidJsonValue = 3808;
    case InvalidLicense = 3809;
    case InvalidMethod = 3810;
    case DuplicateOperation = 3820;
    case DuplicateOperationId = 3821;
    case AmbiguousPath = 3822;
    case PathParameterMismatch = 3823;
    case DuplicateParameter = 3824;
    case ComponentConflict = 3825;
    case UnresolvedReference = 3826;
    case UnknownSecurityScheme = 3827;
    case Unencodable = 3828;
    case DuplicateResponse = 3829;
    case UnreadableHandler = 3830;
    case UnknownType = 3840;
    case UnsupportedType = 3841;
    case ComponentNameTaken = 3842;
    case ItemsOnNonArray = 3843;

    #[Override]
    public static function prefix(): string
    {
        return 'OA';
    }

    #[Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(3800, 3899);
    }
}
