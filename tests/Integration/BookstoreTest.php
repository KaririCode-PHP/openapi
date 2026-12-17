<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Integration;

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Core\Generator\GeneratedSchema;
use KaririCode\OpenApi\Core\Generator\Registrations;
use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\License;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Core\Writer\JsonWriter;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Integration\Router\HandlerAttributes;
use KaririCode\OpenApi\Integration\Router\RouteDescriber;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\BookController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\InternalController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\ReportHandler;
use KaririCode\Router\Core\RouteGroup;
use KaririCode\Router\Core\RouteRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A bookstore's routes, defined on a real kariricode/router registry with
 * groups, a host-free GET route that the router also answers for HEAD,
 * optional parts, a closure and an invokable class, described and written
 * as JSON. The expected document is committed and was checked against the
 * OpenAPI 3.1 schema with openapi-spec-validator.
 */
#[CoversClass(RouteDescriber::class)]
#[CoversClass(HandlerAttributes::class)]
#[CoversClass(SchemaGenerator::class)]
#[CoversClass(GeneratedSchema::class)]
#[CoversClass(Registrations::class)]
#[CoversClass(JsonWriter::class)]
#[CoversClass(Document::class)]
final class BookstoreTest extends TestCase
{
    #[Test]
    public function theRoutesOfABookstoreBecomeItsOpenApiDocument(): void
    {
        $router = new RouteRegistry();
        $router->group('/v1', static function (RouteGroup $v1): void {
            $v1->get('/books', [BookController::class, 'index'], 'books.index');
            $v1->post('/books', [BookController::class, 'store'], 'books.store');
            $v1->get('/books/{id:int}', [BookController::class, 'show'], 'books.show');
            $v1->post('/books/import', [BookController::class, 'import'], 'books.import');
            $v1->get('/archive[/{year:int}]', #[OA\Operation(summary: 'Books by year', tags: ['Books'])] static fn(): null => null, 'archive');
            $v1->get('/reports/daily', ReportHandler::class, 'reports.daily');
        });
        $router->get('/health', [BookController::class, 'health'], 'health');
        $router->post('/internal/cache', [InternalController::class, 'flush'], 'cache.flush');

        $document = new Document(new Info('Bookstore API', '1.0.0', license: new License('MIT', identifier: 'MIT')))
            ->withServer(new Server('https://api.example.com', 'Production'))
            ->withTag(new Tag('Books', 'The catalogue'))
            ->withSecurityScheme('bearer', SecurityScheme::bearer('JWT'))
            ->withSecurityScheme('key', SecurityScheme::apiKey('X-API-Key', ParameterLocation::Header))
            ->withSecurity(new SecurityRequirement(['bearer' => []]));

        $json = new JsonWriter()->write(new RouteDescriber()->describe($router, $document));

        self::assertSame(trim((string) file_get_contents(__DIR__ . '/Fixture/bookstore.json')), $json);
    }
}
