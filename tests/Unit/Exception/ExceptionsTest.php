<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Exception;

use JsonException;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Exception\Category;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\OaCode;
use KaririCode\OpenApi\Exception\OpenApiException;
use KaririCode\OpenApi\Exception\SchemaException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DocumentException::class)]
#[CoversClass(SchemaException::class)]
#[CoversClass(OaCode::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{OpenApiException, OaCode, string}>
     */
    public static function failures(): iterable
    {
        yield 'empty text' => [DocumentException::emptyText('Info', 'title'), OaCode::EmptyText, 'Info needs a non-empty title.'];
        yield 'component name' => [DocumentException::invalidComponentName('a b'), OaCode::InvalidComponentName, 'Component name "a b" must match ^[a-zA-Z0-9.\-_]+$.'];
        yield 'path' => [DocumentException::invalidPath('books'), OaCode::InvalidPath, 'Path "books" must start with "/" and write each parameter as {name}, with no other "{" or "}".'];
        yield 'status' => [DocumentException::invalidStatusCode('600'), OaCode::InvalidStatusCode, 'Response key "600" must be a status code from 100 to 599, a range from 1XX to 5XX, or default.'];
        yield 'media type' => [DocumentException::invalidMediaType('json'), OaCode::InvalidMediaType, 'Media type "json" must read type/subtype, such as application/json.'];
        yield 'path parameter' => [DocumentException::pathParameterNotRequired('id'), OaCode::InvalidParameter, 'Path parameter "id" must be required: a path template always fills it.'];
        yield 'security scheme' => [DocumentException::invalidSecurityScheme('rule.'), OaCode::InvalidSecurityScheme, 'Security scheme: rule.'];
        yield 'schema' => [DocumentException::invalidSchema('minLength', 'must be 0 or more.'), OaCode::InvalidSchema, 'Schema keyword minLength must be 0 or more.'];
        yield 'json value' => [DocumentException::invalidJsonValue('Schema keyword default'), OaCode::InvalidJsonValue, 'Schema keyword default holds a value JSON cannot carry: only null, booleans, finite numbers, strings and arrays of them.'];
        yield 'license' => [DocumentException::invalidLicense(), OaCode::InvalidLicense, 'A license sets an SPDX identifier or a URL, not both.'];
        yield 'method' => [DocumentException::invalidMethod('GET'), OaCode::InvalidMethod, 'Operation key "GET" is not an OpenAPI method: get, put, post, delete, options, head, patch or trace.'];
        yield 'duplicate operation' => [DocumentException::duplicateOperation('/a', 'get'), OaCode::DuplicateOperation, 'Path "/a" already has a get operation.'];
        yield 'duplicate operationId' => [DocumentException::duplicateOperationId('x'), OaCode::DuplicateOperationId, 'operationId "x" is used by two operations; it must be unique in the document.'];
        yield 'ambiguous path' => [DocumentException::ambiguousPath('/a/{x}', '/a/{y}'), OaCode::AmbiguousPath, 'Paths "/a/{x}" and "/a/{y}" differ only in parameter names, so OpenAPI reads them as one path.'];
        yield 'path parameters' => [DocumentException::pathParameterMismatch('/a/{x}', 'x'), OaCode::PathParameterMismatch, 'Path "/a/{x}": parameter "x" must appear both in the template and as a path parameter of every operation.'];
        yield 'duplicate parameter' => [DocumentException::duplicateParameter('q', 'query'), OaCode::DuplicateParameter, 'Parameter "q" in query is listed twice.'];
        yield 'component conflict' => [DocumentException::componentConflict('schema', 'Book'), OaCode::ComponentConflict, 'Schema "Book" is defined twice; a name holds one definition.'];
        yield 'reference' => [DocumentException::unresolvedReference('Book'), OaCode::UnresolvedReference, 'Schema reference "Book" names no schema in components.'];
        yield 'security requirement' => [DocumentException::unknownSecurityScheme('bearer'), OaCode::UnknownSecurityScheme, 'Security requirement "bearer" names no security scheme in components.'];
        yield 'unencodable' => [DocumentException::unencodable(new JsonException('Malformed UTF-8 characters')), OaCode::Unencodable, 'The document cannot be written as JSON: Malformed UTF-8 characters.'];
        yield 'unknown type' => [SchemaException::unknownType('Nope'), OaCode::UnknownType, 'Type "Nope" is neither a PHP built-in type nor a loaded class or enum.'];
        yield 'unsupported type' => [SchemaException::unsupportedType('A::$b', 'it is code, not data'), OaCode::UnsupportedType, '"A::$b" has no JSON Schema: it is code, not data.'];
        yield 'name taken' => [SchemaException::componentNameTaken('Item', 'A\Item', 'B\Item'), OaCode::ComponentNameTaken, 'Component name "Item" belongs to "A\\\\Item"; give "B\\\\Item" another one with #[Component(name: ...)].'];
        yield 'items' => [SchemaException::itemsOnNonArray('A::$b'), OaCode::ItemsOnNonArray, 'Property "A::$b" declares items but is not an array.'];
    }

    #[Test]
    #[DataProvider('failures')]
    public function eachFailureCarriesItsCodeAndAPrefixedMessage(OpenApiException $exception, OaCode $code, string $message): void
    {
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[OA_{$code->value}] {$message}", $exception->getMessage());
        self::assertInstanceOf(Configuration::class, $exception);
        self::assertSame(Category::Configuration, Category::of($exception));
    }

    #[Test]
    public function anUnencodableDocumentKeepsTheJsonFailure(): void
    {
        $json = new JsonException('Malformed UTF-8 characters');

        self::assertSame($json, DocumentException::unencodable($json)->getPrevious());
        self::assertNull(DocumentException::invalidLicense()->getPrevious());
    }

    #[Test]
    public function theCodesSitInTheBlockOfThePackage(): void
    {
        self::assertSame('OA', OaCode::prefix());
        self::assertSame([3800, 3899], [OaCode::block()->first, OaCode::block()->last]);

        foreach (OaCode::cases() as $case) {
            self::assertTrue(OaCode::block()->contains($case->value), $case->name);
        }
    }
}
