<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Attribute;

use Attribute;

/**
 * Leaves something out of the document: a route handler, every route of
 * a controller class, or a public property of a class SchemaGenerator
 * reads. Health checks, internal callbacks and fields a serializer drops
 * are the usual cases. It holds for the classes that extend the one it is
 * on, and for a method or a property that they declare again.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Attribute as OA;
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * final class HealthController
 * {
 *     #[OA\Undocumented]
 *     public function health(): void {}
 * }
 *
 * $router = new RouteRegistry();
 * $router->get('/health', [HealthController::class, 'health']);
 * $document = new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * assert($document->paths === []);
 * ```
 *
 * References: ADR-002; ADR-003.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#paths-object
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::TARGET_PROPERTY)]
final readonly class Undocumented {}
