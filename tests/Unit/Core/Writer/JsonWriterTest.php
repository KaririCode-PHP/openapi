<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Writer;

use JsonException;
use KaririCode\OpenApi\Core\Model\Components;
use KaririCode\OpenApi\Core\Model\Contact;
use KaririCode\OpenApi\Core\Model\Header;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\License;
use KaririCode\OpenApi\Core\Model\MediaType;
use KaririCode\OpenApi\Core\Model\OAuthFlow;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\PathItem;
use KaririCode\OpenApi\Core\Model\RequestBody;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Core\Writer\JsonWriter;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\OaCode;
use KaririCode\OpenApi\Exception\UnencodableDocumentException;
use KaririCode\OpenApi\Exception\UnknownSecuritySchemeException;
use KaririCode\OpenApi\Exception\UnresolvedReferenceException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(JsonWriter::class)]
final class JsonWriterTest extends TestCase
{
    #[Test]
    public function aMinimalDocumentHasItsVersionInfoAndEmptyPaths(): void
    {
        self::assertSame(
            '{"openapi":"3.1.2","info":{"title":"t","version":"1"},"paths":{}}',
            new JsonWriter(pretty: false)->write(self::minimal()),
        );
    }

    #[Test]
    public function everyObjectIsWrittenWithItsFieldsInTheOrderOfTheSpecification(): void
    {
        // The fixture is indented: on one line, a URL followed by an e-mail address reads as a
        // credential to the secret scan. The compact form is the same document re-encoded.
        $expected = trim((string) file_get_contents(__DIR__ . '/Fixture/every-object.json'));

        self::assertSame($expected, new JsonWriter()->write(self::everyObject()));
        self::assertSame(
            json_encode(
                json_decode($expected, false, 512, JSON_THROW_ON_ERROR),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
            ),
            new JsonWriter(pretty: false)->write(self::everyObject()),
        );
    }

    #[Test]
    public function prettyJsonIsTheSameDocumentIndented(): void
    {
        $pretty = new JsonWriter()->write(self::everyObject());
        $compact = new JsonWriter(pretty: false)->write(self::everyObject());

        self::assertTrue(new JsonWriter()->pretty);
        self::assertStringStartsWith("{\n    \"openapi\": \"3.1.2\",\n    \"info\": {\n        \"title\": \"Bookstore\",", $pretty);
        self::assertSame(json_decode($compact, true, 512, JSON_THROW_ON_ERROR), json_decode($pretty, true, 512, JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function aServerAndATagWithoutDescriptionWriteOnlyTheirNames(): void
    {
        self::assertSame(
            '{"openapi":"3.1.2","info":{"title":"t","version":"1"},"servers":[{"url":"/"}],"paths":{},"tags":[{"name":"Books"}]}',
            new JsonWriter(pretty: false)->write(self::minimal()->withServer(new Server('/'))->withTag(new Tag('Books'))),
        );
    }

    #[Test]
    public function theSameDocumentGivesTheSameBytes(): void
    {
        self::assertSame(new JsonWriter()->write(self::everyObject()), new JsonWriter()->write(self::everyObject()));
    }

    #[Test]
    public function componentsAreSortedByNameAndPathsKeepTheirOrder(): void
    {
        $json = new JsonWriter(pretty: false)->write(
            self::minimal()
                ->withSchema('b', Schema::string())
                ->withSchema('B', Schema::string())
                ->withSchema('a', Schema::string())
                ->withSecurityScheme('z', SecurityScheme::bearer())
                ->withSecurityScheme('m', SecurityScheme::mutualTls())
                ->withOperation('/z', OperationMethod::Get, new Operation())
                ->withOperation('/a', OperationMethod::Get, new Operation()),
        );

        self::assertStringContainsString('"paths":{"/z":{"get":{}},"/a":{"get":{}}}', $json);
        self::assertStringContainsString('"schemas":{"B":{"type":"string"},"a":{"type":"string"},"b":{"type":"string"}}', $json);
        self::assertStringContainsString('"securitySchemes":{"m":{"type":"mutualTLS"},"z":{"type":"http","scheme":"bearer"}}', $json);
    }

    #[Test]
    public function aPathItemWritesItsTextsAndItsOperationsInMethodOrder(): void
    {
        $item = new PathItem(['trace' => new Operation(), 'get' => new Operation(), 'patch' => new Operation()], 'Summary', 'Description');
        $json = new JsonWriter(pretty: false)->write(new Document(new Info('t', '1'), paths: ['/a' => $item, '/b' => new PathItem()]));

        self::assertStringContainsString('"paths":{"/a":{"summary":"Summary","description":"Description","get":{},"patch":{},"trace":{}},"/b":{}}', $json);
    }

    #[Test]
    public function schemaKeywordsAreWrittenInOneOrderWhateverTheOrderTheyWereSet(): void
    {
        $schema = Schema::number()
            ->asWriteOnly()
            ->asReadOnly()
            ->asDeprecated()
            ->withMultipleOf(0.5)
            ->withMaximum(10.0, exclusive: true)
            ->withMinimum(0.0, exclusive: true)
            ->withExamples(1.5)
            ->withDefault(2.0)
            ->withFormat('float')
            ->withDescription('A ratio')
            ->withTitle('Ratio')
            ->nullable();

        self::assertSame(
            '{"title":"Ratio","description":"A ratio","type":["number","null"],"format":"float","default":2.0,"examples":[1.5],"multipleOf":0.5,"exclusiveMinimum":0.0,"exclusiveMaximum":10.0,"deprecated":true,"readOnly":true,"writeOnly":true}',
            self::component($schema),
        );
        self::assertSame(
            '{"type":"string","enum":["a","b"],"minLength":1,"maxLength":2,"pattern":"^[ab]$"}',
            self::component(Schema::enum(['a', 'b'])->withPattern('^[ab]$')->withLength(1, 2)),
        );
        self::assertSame(
            '{"type":"array","items":{"$ref":"#/components/schemas/Any"},"minItems":1}',
            self::component(Schema::array(Schema::ref('Any'))->withItemCount(1)),
        );
    }

    #[Test]
    public function compositionsAndAdditionalPropertiesHoldWrittenSchemas(): void
    {
        $schema = Schema::object(['a' => Schema::string()->nullable()])
            ->withAdditionalProperties(Schema::integer())
            ->withProperty('b', Schema::allOf(Schema::ref('Any'), Schema::object()));

        self::assertSame(
            '{"type":"object","properties":{"a":{"type":["string","null"]},"b":{"allOf":[{"$ref":"#/components/schemas/Any"},{"type":"object"}]}},"additionalProperties":{"type":"integer"}}',
            self::component($schema),
        );
        self::assertSame('{"anyOf":[{"type":"string"},{"type":"null"}]}', self::component(Schema::anyOf(Schema::string(), Schema::null())));
        self::assertSame('{"oneOf":[{},{"type":"boolean"}]}', self::component(Schema::oneOf(Schema::any(), Schema::boolean())));
    }

    /**
     * @return iterable<string, array{Document}>
     */
    public static function danglingReferences(): iterable
    {
        $operation = static fn(Operation $operation): Document => self::minimal()->withOperation('/a', OperationMethod::Post, $operation);
        $missing = Schema::array(Schema::ref('Missing'));

        yield 'in a component' => [self::minimal()->withSchema('A', Schema::object(['m' => $missing]))];
        yield 'in a parameter' => [$operation(new Operation(parameters: [Parameter::query('q', $missing)]))];
        yield 'in a request body' => [$operation(new Operation(requestBody: RequestBody::json($missing)))];
        yield 'in a response' => [$operation(new Operation(responses: [200 => Response::json('Ok', $missing)]))];
        yield 'in a header' => [$operation(new Operation(responses: [200 => new Response('Ok', headers: ['X' => new Header($missing)])]))];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('danglingReferences')]
    public function aReferenceMustNameASchemaOfTheComponents(Document $document): void
    {
        $this->expectExceptionObject(UnresolvedReferenceException::named('Missing'));

        new JsonWriter()->write($document);
    }

    #[Test]
    public function aBodyWithoutASchemaHasNothingToResolve(): void
    {
        $document = self::minimal()->withOperation('/a', OperationMethod::Post, new Operation(
            requestBody: new RequestBody(['text/plain' => new MediaType()]),
            responses: [200 => new Response('Ok', ['text/plain' => new MediaType()])],
        ));

        self::assertStringContainsString('"content":{"text/plain":{}}', new JsonWriter(pretty: false)->write($document));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRequirementOfTheDocumentMustNameAScheme(): void
    {
        $this->expectExceptionObject(UnknownSecuritySchemeException::named('bearer'));

        new JsonWriter()->write(self::minimal()->withSecurity(new SecurityRequirement(['bearer' => []])));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRequirementOfAnOperationMustNameAScheme(): void
    {
        $document = self::minimal()
            ->withSecurityScheme('key', SecurityScheme::apiKey('k', ParameterLocation::Query))
            ->withOperation('/a', OperationMethod::Get, new Operation(security: [new SecurityRequirement(['key' => []]), new SecurityRequirement(['oauth' => ['read']])]));

        $this->expectExceptionObject(UnknownSecuritySchemeException::named('oauth'));

        new JsonWriter()->write($document);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aTextThatIsNotUtf8IsRefused(): void
    {
        try {
            new JsonWriter()->write(new Document(new Info("Caf\xE9", '1')));
            self::fail('Latin-1 text must not be written as JSON');
        } catch (UnencodableDocumentException $e) {
            self::assertSame(OaCode::Unencodable, $e->errorCode);
            self::assertInstanceOf(JsonException::class, $e->getPrevious());
            self::assertSame(JSON_ERROR_UTF8, $e->jsonError);
            self::assertSame(JSON_ERROR_UTF8, $e->getPrevious()->getCode());
        }
    }

    #[Test]
    public function aTextCannotLeaveItsJsonString(): void
    {
        $text = "a\"},\"paths\":{\"/x\":{}},\"b\":{\"\n\\";
        $document = new Document(new Info($text, '1'))->withSchema('S', Schema::object([$text => Schema::enum([$text])]));

        self::assertSame(
            [
                'openapi' => '3.1.2',
                'info' => ['title' => $text, 'version' => '1'],
                'paths' => [],
                'components' => ['schemas' => ['S' => ['type' => 'object', 'properties' => [$text => ['type' => 'string', 'enum' => [$text]]]]]],
            ],
            json_decode(new JsonWriter()->write($document), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function unicodeAndSlashesAreWrittenAsTheyAre(): void
    {
        $json = new JsonWriter(pretty: false)->write(new Document(new Info('Livraria — São Paulo', '1/2')));

        self::assertStringContainsString('"title":"Livraria — São Paulo","version":"1/2"', $json);
    }

    private static function minimal(): Document
    {
        return new Document(new Info('t', '1'));
    }

    /**
     * The JSON of $schema, written as the component S next to the empty component Any.
     */
    private static function component(Schema $schema): string
    {
        $json = new JsonWriter(pretty: false)->write(self::minimal()->withSchema('Any', Schema::any())->withSchema('S', $schema));
        $prefix = '{"openapi":"3.1.2","info":{"title":"t","version":"1"},"paths":{},"components":{"schemas":{"Any":{},"S":';

        self::assertStringStartsWith($prefix, $json);
        self::assertStringEndsWith('}}}', $json);

        return substr($json, strlen($prefix), -3);
    }

    private static function everyObject(): Document
    {
        return new Document(new Info('Bookstore', '1.0.0', 'Books.', 'All of them.', 'https://example.com/terms', new Contact('Team', 'https://example.com', 'api@example.com'), new License('MIT', identifier: 'MIT')))
            ->withServer(new Server('https://api.example.com', 'Production'))
            ->withTag(new Tag('Books', 'The catalogue'))
            ->withSecurity(new SecurityRequirement(['oauth' => ['read']]))
            ->withSecurity(new SecurityRequirement())
            ->withSecurityScheme('oauth', SecurityScheme::oauth2(
                [
                    'clientCredentials' => new OAuthFlow(tokenUrl: 'https://a.example.com/token'),
                    'implicit' => new OAuthFlow(authorizationUrl: 'https://a.example.com/authorize', refreshUrl: 'https://a.example.com/refresh', scopes: ['read' => 'Read']),
                ],
                'OAuth',
            ))
            ->withSecurityScheme('key', SecurityScheme::apiKey('X-Key', ParameterLocation::Header))
            ->withSchema('Book', Schema::object(['id' => Schema::integer('int64')->withMinimum(1), 'tags' => Schema::array(Schema::string())->withItemCount(0, 5, true)], ['id'])->withAdditionalProperties(false))
            ->withSchema('Any', Schema::any())
            ->withOperation('/books/{id}', OperationMethod::Delete, new Operation(
                operationId: 'books.remove',
                parameters: [Parameter::path('id', Schema::integer())],
                responses: [204 => new Response('Removed')],
                deprecated: true,
                security: [],
            ))
            ->withOperation('/books/{id}', OperationMethod::Get, new Operation(
                operationId: 'books.show',
                summary: 'One book',
                description: 'By id.',
                tags: ['Books'],
                parameters: [Parameter::path('id', Schema::integer(), 'The id'), new Parameter('X-Trace', ParameterLocation::Header, Schema::string(), true, null, true)],
                responses: [
                    200 => new Response('The book', ['application/json' => new MediaType(Schema::ref('Book'))], ['ETag' => new Header(Schema::string(), 'Version', true, true)]),
                    'default' => new Response('Error', ['application/problem+json' => new MediaType()]),
                ],
                security: [new SecurityRequirement(['key' => []])],
            ))
            ->withOperation('/books', OperationMethod::Post, new Operation(requestBody: new RequestBody(['application/json' => new MediaType(Schema::ref('Book'))], 'The book', true)));
    }

    /** PHP turns "0" into an integer key, and json_encode() writes a list for the keys 0, 1 and so on: the schema was not valid. */
    #[Test]
    #[Group('fail-closed')]
    public function everyMapIsAnObjectWhateverItsNamesAre(): void
    {
        $digits = Schema::object(['0' => Schema::string(), '1' => Schema::integer()], ['1']);
        $document = new Document(
            info: new Info('t', '1'),
            components: new Components(
                ['0' => $digits, '1' => Schema::ref('0')],
                ['0' => SecurityScheme::bearer()],
            ),
            security: [new SecurityRequirement(['0' => []])],
        )->withOperation('/a', OperationMethod::Get, new Operation(responses: [200 => new Response('ok', headers: ['0' => new Header(Schema::string())])]));

        $json = new JsonWriter(pretty: false)->write($document);

        self::assertStringContainsString('"properties":{"0":{"type":"string"},"1":{"type":"integer"}},"required":["1"]', $json);
        self::assertStringContainsString('"schemas":{"0":{"type":"object"', $json);
        self::assertStringContainsString('"securitySchemes":{"0":{"type":"http","scheme":"bearer"}}', $json);
        self::assertStringContainsString('"security":[{"0":[]}]', $json);
        self::assertStringContainsString('"headers":{"0":{"schema":{"type":"string"}}}', $json);
    }
}
