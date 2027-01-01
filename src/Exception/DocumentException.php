<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

// ── Exception: DocumentException ─────────────────────────────────────
// An OpenAPI document built wrong (codes 3800–3830).
// ─────────────────────────────────────────────────────────────────────

/**
 * An OpenAPI document that OpenAPI 3.1 does not allow: an object of the
 * model built with a value the specification forbids, two operations that
 * clash, a reference to a component that does not exist. Thrown while the
 * document is built or written, so a broken description never reaches a
 * reader.
 *
 * Implemented by the final failures AmbiguousPathException (OA_3822),
 * ComponentConflictException (OA_3825), DuplicateOperationException
 * (OA_3820), DuplicateOperationIdException (OA_3821),
 * DuplicateParameterException (OA_3824), DuplicateResponseException
 * (OA_3829), EmptyTextException (OA_3800),
 * InvalidComponentNameException (OA_3801), InvalidJsonValueException
 * (OA_3808), InvalidLicenseException (OA_3809), InvalidMediaTypeException
 * (OA_3804), InvalidMethodException (OA_3810), InvalidParameterException
 * (OA_3805), InvalidPathException (OA_3802), InvalidSchemaException
 * (OA_3807), InvalidSecuritySchemeException (OA_3806),
 * InvalidStatusCodeException (OA_3803), PathParameterMismatchException
 * (OA_3823), UnencodableDocumentException (OA_3828),
 * UnknownSecuritySchemeException (OA_3827), UnreadableHandlerException
 * (OA_3830), UnresolvedReferenceException (OA_3826). Since 3.0.0 it is an interface: each failure is its own final
 * class (ADR-007), and a catch of this name keeps working.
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
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\DocumentException;
 * use KaririCode\OpenApi\Exception\OaCode;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withSchema('Page', Schema::array(Schema::ref('Book')));   // no 'Book' component
 *
 * try {
 *     new JsonWriter()->write($document);
 * } catch (DocumentException $refused) {
 *     assert($refused->errorCode === OaCode::UnresolvedReference);
 * }
 * assert(isset($refused));
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html
 *
 * @api
 */
interface DocumentException extends OpenApiException {}
