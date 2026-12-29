<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Integration\Router;

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Core\Generator\SchemaGenerator;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\MediaType;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\RequestBody;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;
use KaririCode\OpenApi\Exception\AmbiguousPathException;
use KaririCode\OpenApi\Exception\ComponentNameTakenException;
use KaririCode\OpenApi\Integration\Router\RouteDescriber;
use KaririCode\OpenApi\Tests\Support\Fixture\Catalog\Item as CatalogItem;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\BookController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\InternalController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\ReportHandler;
use KaririCode\OpenApi\Tests\Support\Fixture\Orders\Item as OrderItem;
use KaririCode\Router\Core\RouteRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteDescriber::class)]
final class RouteDescriberTest extends TestCase
{
    #[Test]
    public function aControllerRouteBecomesAnOperationWithEverythingItsAttributesSay(): void
    {
        $router = new RouteRegistry();
        $router->get('/books', [BookController::class, 'index'], 'books.index');

        $document = self::describe($router);
        $operation = $document->paths['/books']->operations['get'];

        self::assertSame(['get'], array_keys($document->paths['/books']->operations));
        self::assertSame('books.index', $operation->operationId);
        self::assertSame('Books', $operation->summary);
        self::assertSame('A page of the catalogue.', $operation->description);
        self::assertSame(['Books', 'Catalogue', 'Public'], $operation->tags);
        self::assertSame([], $operation->security);
        self::assertFalse($operation->deprecated);
        self::assertNull($operation->requestBody);
        self::assertEquals(
            [
                Parameter::query('page', Schema::integer(), 'Page, from 1'),
                Parameter::query('status', Schema::ref('BookStatus')),
                Parameter::header('X-Request-Id', Schema::string(), required: true),
            ],
            $operation->parameters,
        );
        self::assertEquals([200 => Response::json('A page of books', Schema::array(Schema::ref('Book')))], $operation->responses);
        self::assertEqualsCanonicalizing(['Author', 'Book', 'BookStatus'], array_keys($document->components->schemas));
    }

    #[Test]
    public function aPathParameterDeclaredByTheHandlerReplacesTheRoutersOwn(): void
    {
        $router = new RouteRegistry();
        $router->get('/books/{id:int}', [BookController::class, 'show'], 'books.show');

        $operation = self::describe($router)->paths['/books/{id}']->operations['get'];

        self::assertEquals([Parameter::path('id', Schema::integer(), 'The book id')], $operation->parameters);
        self::assertEquals(
            [
                200 => Response::json('The book', Schema::ref('Book')),
                404 => new Response('No such book'),
                'default' => new Response('Unexpected error', ['text/plain' => new MediaType(Schema::string())]),
            ],
            $operation->responses,
        );
        self::assertSame(['Books', 'Catalogue'], $operation->tags);
        self::assertNull($operation->security);
    }

    #[Test]
    public function aRequestBodyDeprecationAndSecurityComeFromTheAttributes(): void
    {
        $router = new RouteRegistry();
        $router->post('/books', [BookController::class, 'store'], 'books.store');
        $router->post('/books/import', [BookController::class, 'import']);

        $document = self::describe($router);
        $store = $document->paths['/books']->operations['post'];
        $import = $document->paths['/books/import']->operations['post'];

        self::assertSame('addBook', $store->operationId);
        self::assertTrue($store->deprecated);
        self::assertEquals([new SecurityRequirement(['bearer' => []]), new SecurityRequirement(['key' => []])], $store->security);
        self::assertEquals(RequestBody::json(Schema::ref('Book'), 'The book to add'), $store->requestBody);
        self::assertEquals(new RequestBody(['text/csv' => new MediaType(Schema::array(Schema::string()))]), $import->requestBody);
        self::assertNull($import->operationId);
        self::assertSame([], $import->responses);
    }

    #[Test]
    public function eachRouterParameterTypeGetsItsSchema(): void
    {
        $router = new RouteRegistry();
        $router->get('/a/{i:int}/{s:slug}/{u:uuid}/{t}/{x:string}/{d:regex(\d{4})}/{rest:any}', static fn(): null => null, 'typed');

        $parameters = self::describe($router)->paths['/a/{i}/{s}/{u}/{t}/{x}/{d}/{rest}']->operations['get']->parameters;

        self::assertEquals(
            [
                Parameter::path('i', Schema::integer()->withMinimum(0)),
                Parameter::path('s', Schema::string()->withPattern('^[a-z0-9]+(?:-[a-z0-9]+)*$')),
                Parameter::path('u', Schema::string('uuid')),
                Parameter::path('t', Schema::string()),
                Parameter::path('x', Schema::string()),
                Parameter::path('d', Schema::string()->withPattern('^(?:\d{4})$')),
                Parameter::path('rest', Schema::string()),
            ],
            $parameters,
        );
    }

    #[Test]
    public function optionalPartsBecomeOnePathPerVariantShortestFirst(): void
    {
        $router = new RouteRegistry();
        $router->get('/archive[/{year:int}[/{month:int}]]', static fn(): null => null, 'archive');

        $paths = self::describe($router)->paths;

        self::assertSame(['/archive', '/archive/{year}', '/archive/{year}/{month}'], array_keys($paths));
        self::assertSame(['archive', 'archive.1', 'archive.2'], array_map(static fn($item): ?string => $item->operations['get']->operationId, array_values($paths)));
        self::assertSame([], $paths['/archive']->operations['get']->parameters);
        self::assertSame(['year', 'month'], array_map(static fn(Parameter $parameter): string => $parameter->name, $paths['/archive/{year}/{month}']->operations['get']->parameters));
    }

    #[Test]
    public function aPathParameterDeclaredForALongerVariantStaysOutOfTheShorterOne(): void
    {
        $router = new RouteRegistry();
        $router->get('/books[/{id:int}]', #[OA\Parameter('id', ParameterLocation::Path, ScalarType::Integer, description: 'The book id')] static fn(): null => null);

        $paths = self::describe($router)->paths;

        self::assertSame([], $paths['/books']->operations['get']->parameters);
        self::assertEquals([Parameter::path('id', Schema::integer(), 'The book id')], $paths['/books/{id}']->operations['get']->parameters);
    }

    #[Test]
    public function aRouteWithoutANameHasNoOperationIdWhateverItsMethodsAndVariants(): void
    {
        $router = new RouteRegistry();
        $router->route(['GET', 'POST'], '/feed[/{page:int}]', static fn(): null => null);

        $paths = self::describe($router)->paths;

        foreach (['/feed', '/feed/{page}'] as $path) {
            foreach (['get', 'post'] as $method) {
                self::assertNull($paths[$path]->operations[$method]->operationId, "{$method} {$path}");
            }
        }
    }

    #[Test]
    public function tagsKeepTheClassesFirstAndEachOnce(): void
    {
        $router = new RouteRegistry();
        $router->get('/stock', [BookController::class, 'stock'], 'stock');

        self::assertSame(['Books', 'Catalogue', 'Stock'], self::describe($router)->paths['/stock']->operations['get']->tags);
    }

    #[Test]
    public function aRouteWithSeveralMethodsSuffixesTheMethodToItsOperationId(): void
    {
        $router = new RouteRegistry();
        $router->route(['PUT', 'PATCH'], '/books/{id:int}', static fn(): null => null, 'books.update');
        $router->route(['DELETE'], '/books/{id:int}[/{force}]', static fn(): null => null, 'books.remove');

        $document = self::describe($router);

        self::assertSame('books.update.put', $document->paths['/books/{id}']->operations['put']->operationId);
        self::assertSame('books.update.patch', $document->paths['/books/{id}']->operations['patch']->operationId);
        self::assertSame('books.remove', $document->paths['/books/{id}']->operations['delete']->operationId);
        self::assertSame('books.remove.1', $document->paths['/books/{id}/{force}']->operations['delete']->operationId);
    }

    #[Test]
    public function theHeadOfAGetRouteAndMethodsOpenApiCannotDescribeAreLeftOut(): void
    {
        $router = new RouteRegistry();
        $router->get('/books', static fn(): null => null, 'books');
        $router->route(['HEAD'], '/ping', static fn(): null => null, 'ping');
        $router->route(['UNARY'], '/books.v1.Catalog/List', static fn(): null => null, 'grpc');
        $router->route(['POST', 'SUBSCRIBE'], '/events', static fn(): null => null, 'events');

        $document = self::describe($router);

        self::assertSame(['/books', '/ping', '/events'], array_keys($document->paths));
        self::assertSame(['get'], array_keys($document->paths['/books']->operations));
        self::assertSame(['head'], array_keys($document->paths['/ping']->operations));
        self::assertSame('ping', $document->paths['/ping']->operations['head']->operationId);
        self::assertSame('events', $document->paths['/events']->operations['post']->operationId);
    }

    #[Test]
    #[Group('fail-closed')]
    public function undocumentedHandlersAreLeftOut(): void
    {
        $router = new RouteRegistry();
        $router->get('/health', [BookController::class, 'health'], 'health');
        $router->post('/cache/flush', [InternalController::class, 'flush'], 'flush');
        $router->get('/hidden', #[OA\Undocumented] static fn(): null => null, 'hidden');
        $router->get('/report', ReportHandler::class, 'report');

        self::assertSame(['/report'], array_keys(self::describe($router)->paths));
    }

    /** @return iterable<string, array{string|array{string, string}}> */
    public static function unreadableHandlers(): iterable
    {
        yield 'a mistyped method of an #[Undocumented] class' => [[InternalController::class, 'flsh']];
        yield 'a mistyped method next to an #[Undocumented] one' => [BookController::class . '::helth'];
        yield 'a mistyped class' => [['App\\Http\\InternalControler', 'flush']];
        yield 'an invokable class that is not loaded' => ['App\\Http\\FlushCache'];
        yield 'a class that is not invokable' => [InternalController::class];
        yield 'a service id' => ['cache.flush'];
    }

    /** @param string|array{string, string} $handler */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('unreadableHandlers')]
    public function aRouteWhoseHandlerCannotBeReadIsLeftOut(string|array $handler): void
    {
        $router = new RouteRegistry();
        $router->post('/cache/flush', $handler, 'flush');
        $router->get('/report', ReportHandler::class, 'report');

        self::assertSame(['/report'], array_keys(self::describe($router)->paths));
    }

    #[Test]
    public function theDocumentKeepsWhatItHadAndGrowsInTheRoutersOrder(): void
    {
        $router = new RouteRegistry();
        $router->get('/b', static fn(): null => null);
        $router->get('/a', static fn(): null => null);
        $document = new Document(new Info('t', '1'))
            ->withServer(new Server('https://api.example.com'))
            ->withOperation('/c', \KaririCode\OpenApi\Enum\OperationMethod::Get, new Operation(operationId: 'c'));

        $described = new RouteDescriber()->describe($router, $document);

        self::assertSame(['/c', '/b', '/a'], array_keys($described->paths));
        self::assertSame($document->servers, $described->servers);
        self::assertNull($described->paths['/b']->operations['get']->operationId);
    }

    #[Test]
    public function pathsThatDifferOnlyInParameterNamesFail(): void
    {
        $router = new RouteRegistry();
        $router->get('/books/{id:int}', static fn(): null => null);
        $router->get('/books/{slug:slug}', static fn(): null => null);

        $this->expectExceptionObject(AmbiguousPathException::between('/books/{id}', '/books/{slug}'));

        self::describe($router);
    }

    #[Test]
    public function twoClassesForOneComponentNameFailAcrossRoutes(): void
    {
        $router = new RouteRegistry();
        $router->get('/catalog', #[OA\Response(200, 'Item', CatalogItem::class)] static fn(): null => null);
        $router->get('/catalog/again', #[OA\Response(200, 'Item', CatalogItem::class)] static fn(): null => null);
        $router->get('/orders', #[OA\Response(200, 'Item', OrderItem::class)] static fn(): null => null);

        $this->expectExceptionObject(ComponentNameTakenException::claimed('Item', CatalogItem::class, OrderItem::class));

        self::describe($router);
    }

    #[Test]
    public function aQueryParameterTypedByAnEnumRefersToItsComponent(): void
    {
        $router = new RouteRegistry();
        $router->get('/x', #[OA\Parameter('p', ParameterLocation::Cookie, \KaririCode\OpenApi\Tests\Support\Fixture\Priority::class)] static fn(): null => null);

        $document = self::describe($router);

        self::assertEquals([Parameter::cookie('p', Schema::ref('Priority'))], $document->paths['/x']->operations['get']->parameters);
        self::assertEquals(['Priority' => Schema::enum([1, 2])], $document->components->schemas);
    }

    #[Test]
    public function aGeneratorCanBeGiven(): void
    {
        $router = new RouteRegistry();
        $router->get('/books', [BookController::class, 'index']);

        $document = new RouteDescriber(new SchemaGenerator())->describe($router, new Document(new Info('t', '1')));

        self::assertArrayHasKey('Book', $document->components->schemas);
    }

    private static function describe(RouteRegistry $router): Document
    {
        return new RouteDescriber()->describe($router, new Document(new Info('Bookstore', '1.0.0')));
    }
}
