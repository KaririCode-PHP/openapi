<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: DuplicateResponseException ────────────────────────
// Two responses that cannot stand under one status (code 3829).
// ─────────────────────────────────────────────────────────────────────

/**
 * Two #[Response] attributes of a handler that cannot be one response: both
 * give the same media type, both give no body, or their descriptions
 * differ. A status has one description and one body per media type.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3829
 * (OaCode::DuplicateResponse). Its private constructor fixes the code; each named
 * constructor states one rule. It implements DocumentException, so a catch
 * of that name takes it with the other failures of its block.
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
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\DuplicateResponseException;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class BookController
 * {
 *     #[OA\Response(404, 'No such book')]
 *     #[OA\Response(404, 'Not for sale')]
 *     public function show(int $id): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/books/{id:int}', [BookController::class, 'show']);
 *
 * try {
 *     new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * } catch (DuplicateResponseException $refused) {
 *     assert($refused->status === '404');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Responses Object; KaririCode
 * Specification 4.8.1 §8.4; ADR-003, ADR-006, ADR-007.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#responses-object
 *
 * @api
 */
final class DuplicateResponseException extends ConfigurationFailure implements DocumentException
{
    /** The status of both responses, a code, a range or default. */
    public private(set) string $status = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::DuplicateResponse, message: $message);
    }

    public static function mediaTypeTwice(int|string $status, string $mediaType): self
    {
        $failure = new self('Status ' . self::quote((string) $status) . ' has two bodies of ' . self::quote($mediaType) . '.');
        $failure->status = (string) $status;

        return $failure;
    }

    public static function withoutBodyTwice(int|string $status): self
    {
        $failure = new self('Status ' . self::quote((string) $status) . ' has two responses without a body.');
        $failure->status = (string) $status;

        return $failure;
    }

    public static function descriptionsDiffer(int|string $status): self
    {
        $failure = new self('Status ' . self::quote((string) $status) . ' has two descriptions; give its responses the same one.');
        $failure->status = (string) $status;

        return $failure;
    }
}
