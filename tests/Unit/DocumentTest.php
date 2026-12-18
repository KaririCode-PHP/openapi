<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit;

use KaririCode\OpenApi\Core\Model\Components;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\PathItem;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Exception\AmbiguousPathException;
use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\DuplicateOperationException;
use KaririCode\OpenApi\Exception\DuplicateOperationIdException;
use KaririCode\OpenApi\Exception\InvalidPathException;
use KaririCode\OpenApi\Exception\PathParameterMismatchException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Document::class)]
final class DocumentTest extends TestCase
{
    #[Test]
    public function itFollowsOpenApi312(): void
    {
        self::assertSame('3.1.2', Document::OPENAPI);
    }

    #[Test]
    public function withersAddWhatTheyNameAndKeepTheRest(): void
    {
        $info = new Info('Bookstore', '1.0.0');
        $document = new Document($info)
            ->withServer(new Server('https://a.example.com'))
            ->withServer(new Server('https://b.example.com'))
            ->withTag(new Tag('Books'))
            ->withSecurity(new SecurityRequirement(['bearer' => []]))
            ->withSecurity(new SecurityRequirement(['key' => []]))
            ->withSchema('Book', Schema::string())
            ->withSecurityScheme('bearer', SecurityScheme::bearer())
            ->withOperation('/books', OperationMethod::Get, new Operation(operationId: 'list'))
            ->withOperation('/books', OperationMethod::Post, new Operation(operationId: 'add'))
            ->withOperation('/authors', OperationMethod::Get, new Operation());

        self::assertSame($info, $document->info);
        self::assertSame(['https://a.example.com', 'https://b.example.com'], array_map(static fn(Server $server): string => $server->url, $document->servers));
        self::assertEquals([new Tag('Books')], $document->tags);
        self::assertEquals([new SecurityRequirement(['bearer' => []]), new SecurityRequirement(['key' => []])], $document->security);
        self::assertEquals(['Book' => Schema::string()], $document->components->schemas);
        self::assertEquals(['bearer' => SecurityScheme::bearer()], $document->components->securitySchemes);
        self::assertSame(['/books', '/authors'], array_keys($document->paths));
        self::assertSame(['get', 'post'], array_keys($document->paths['/books']->operations));
    }

    #[Test]
    public function aTagListedAgainChangesNothingAndAnotherOfTheSameNameFails(): void
    {
        $document = new Document(new Info('t', '1'))->withTag(new Tag('Books', 'All of them'));

        self::assertSame($document, $document->withTag(new Tag('Books', 'All of them')));

        $this->expectExceptionObject(ComponentConflictException::tagDefinedTwice('Books'));

        $document->withTag(new Tag('Books', 'Other'));
    }

    #[Test]
    public function tagsGivenToTheConstructorAreUnique(): void
    {
        $this->expectExceptionObject(ComponentConflictException::tagDefinedTwice('Books'));

        new Document(new Info('t', '1'), tags: [new Tag('Books'), new Tag('Authors'), new Tag('Books')]);
    }

    #[Test]
    public function aMethodHoldsOneOperationPerPath(): void
    {
        $document = new Document(new Info('t', '1'))->withOperation('/books', OperationMethod::Get, new Operation());

        $this->expectExceptionObject(DuplicateOperationException::on('/books', OperationMethod::Get));

        $document->withOperation('/books', OperationMethod::Get, new Operation());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function brokenPaths(): iterable
    {
        yield 'no leading slash' => ['books'];
        yield 'empty' => [''];
        yield 'unclosed brace' => ['/books/{id'];
        yield 'stray closing brace' => ['/books/id}'];
        yield 'nested braces' => ['/books/{{id}}'];
        yield 'slash in a name' => ['/books/{a/b}'];
        yield 'empty name' => ['/books/{}'];
    }

    #[Test]
    #[DataProvider('brokenPaths')]
    public function aPathIsATemplateThatStartsWithASlash(string $path): void
    {
        $this->expectExceptionObject(InvalidPathException::notATemplate($path));

        new Document(new Info('t', '1'), paths: [$path => new PathItem()]);
    }

    #[Test]
    public function aTemplateNamesEachParameterOnce(): void
    {
        $this->expectExceptionObject(InvalidPathException::parameterNamedTwice('/books/{id}/copies/{id}', 'id'));

        new Document(new Info('t', '1'), paths: ['/books/{id}/copies/{id}' => new PathItem()]);
    }

    #[Test]
    public function pathsThatDifferOnlyInParameterNamesAreOnePath(): void
    {
        $document = new Document(new Info('t', '1'))
            ->withOperation('/books/{id}', OperationMethod::Get, new Operation(parameters: [Parameter::path('id', Schema::integer())]));

        $this->expectExceptionObject(AmbiguousPathException::between('/books/{id}', '/books/{slug}'));

        $document->withOperation('/books/{slug}', OperationMethod::Delete, new Operation(parameters: [Parameter::path('slug', Schema::string())]));
    }

    #[Test]
    public function everyTemplateNameNeedsAPathParameter(): void
    {
        $this->expectExceptionObject(PathParameterMismatchException::undeclared('/books/{id}/copies/{copy}', 'copy'));

        new Document(new Info('t', '1'))->withOperation(
            '/books/{id}/copies/{copy}',
            OperationMethod::Get,
            new Operation(parameters: [Parameter::path('id', Schema::integer()), Parameter::query('copy', Schema::integer())]),
        );
    }

    #[Test]
    public function everyPathParameterNeedsATemplateName(): void
    {
        $this->expectExceptionObject(PathParameterMismatchException::notInTemplate('/books/{id}', 'isbn'));

        new Document(new Info('t', '1'))->withOperation(
            '/books/{id}',
            OperationMethod::Get,
            new Operation(parameters: [Parameter::path('id', Schema::integer()), Parameter::path('isbn', Schema::string())]),
        );
    }

    #[Test]
    public function aPathItemWithoutOperationsNeedsNoParameters(): void
    {
        $document = new Document(new Info('t', '1'), paths: ['/books/{id}' => new PathItem(summary: 'Reserved')]);

        self::assertSame(['/books/{id}'], array_keys($document->paths));
    }

    #[Test]
    public function operationIdsAreUniqueAcrossPaths(): void
    {
        $document = new Document(new Info('t', '1'))
            ->withOperation('/books', OperationMethod::Get, new Operation(operationId: 'list'))
            ->withOperation('/books', OperationMethod::Post, new Operation())
            ->withOperation('/authors', OperationMethod::Post, new Operation());

        self::assertCount(2, $document->paths);

        $this->expectExceptionObject(DuplicateOperationIdException::named('list'));

        $document->withOperation('/authors', OperationMethod::Get, new Operation(operationId: 'list'));
    }

    #[Test]
    public function aNumericOperationIdIsStillNamedInTheFailure(): void
    {
        $document = new Document(new Info('t', '1'))->withOperation('/a', OperationMethod::Get, new Operation(operationId: '42'));

        $this->expectExceptionObject(DuplicateOperationIdException::named('42'));

        $document->withOperation('/b', OperationMethod::Get, new Operation(operationId: '42'));
    }

    #[Test]
    public function aSchemaOrASchemeOfTheComponentsKeepsItsName(): void
    {
        $document = new Document(new Info('t', '1'), components: new Components(['Book' => Schema::string()]));

        try {
            $document->withSchema('Book', Schema::integer());
            self::fail('Book already holds a schema');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3825] Schema "Book" is defined twice; a name holds one definition.', $e->getMessage());
        }

        $this->expectExceptionObject(ComponentConflictException::securitySchemeDefinedTwice('key'));

        $document->withSecurityScheme('key', SecurityScheme::bearer())->withSecurityScheme('key', SecurityScheme::http('basic'));
    }
}
