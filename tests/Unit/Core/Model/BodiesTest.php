<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use KaririCode\OpenApi\Core\Model\Header;
use KaririCode\OpenApi\Core\Model\MediaType;
use KaririCode\OpenApi\Core\Model\RequestBody;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\InvalidMediaTypeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(MediaType::class)]
#[CoversClass(RequestBody::class)]
#[CoversClass(Response::class)]
#[CoversClass(Header::class)]
final class BodiesTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function mediaTypes(): iterable
    {
        yield 'json' => ['application/json'];
        yield 'vendor' => ['application/vnd.api+json'];
        yield 'any' => ['*/*'];
        yield 'any image' => ['image/*'];
        yield 'with a parameter' => ['text/plain; charset=utf-8'];
        yield 'symbols' => ['application/x-www-form-urlencoded'];
    }

    #[Test]
    #[DataProvider('mediaTypes')]
    public function aMediaTypeNameIsAccepted(string $name): void
    {
        $body = new RequestBody([$name => new MediaType()]);

        self::assertSame([$name], array_keys($body->content));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notMediaTypes(): iterable
    {
        yield 'no subtype' => ['json'];
        yield 'empty' => [''];
        yield 'two slashes' => ['application/json/x'];
        yield 'space inside' => ['application/ json'];
        yield 'line break in a parameter' => ["text/plain; a=b\nX: y"];
        yield 'starts with a symbol' => ['+app/json'];
    }

    #[Test]
    #[DataProvider('notMediaTypes')]
    public function aBrokenMediaTypeIsRefused(string $name): void
    {
        $this->expectExceptionObject(InvalidMediaTypeException::named($name));

        MediaType::check([$name => new MediaType()]);
    }

    #[Test]
    public function aRequestBodyChecksItsMediaTypes(): void
    {
        $this->expectExceptionObject(InvalidMediaTypeException::named('json'));

        new RequestBody(['application/json' => new MediaType(), 'json' => new MediaType()]);
    }

    #[Test]
    public function aRequestBodyNeedsContent(): void
    {
        $this->expectExceptionObject(EmptyTextException::in('RequestBody', 'content'));

        new RequestBody([]);
    }

    #[Test]
    public function aJsonRequestBodyIsRequired(): void
    {
        $body = RequestBody::json(Schema::ref('Book'), 'The book');

        self::assertTrue($body->required);
        self::assertSame('The book', $body->description);
        self::assertEquals(['application/json' => new MediaType(Schema::ref('Book'))], $body->content);
        self::assertFalse(new RequestBody(['text/plain' => new MediaType()])->required);
    }

    #[Test]
    public function aRequestBodyDescriptionIsNotEmpty(): void
    {
        $this->expectExceptionObject(EmptyTextException::in('RequestBody', 'description'));

        new RequestBody(['text/plain' => new MediaType()], '');
    }

    #[Test]
    public function aResponseNeedsADescriptionAndNamedHeaders(): void
    {
        $response = new Response('Created', headers: ['Location' => new Header(Schema::string('uri'), 'Where it is', true, true)]);

        self::assertSame('Created', $response->description);
        self::assertSame([], $response->content);
        self::assertTrue($response->headers['Location']->required);
        self::assertTrue($response->headers['Location']->deprecated);
        self::assertSame('Where it is', $response->headers['Location']->description);
        self::assertEquals(['application/json' => new MediaType(Schema::string())], Response::json('Text', Schema::string())->content);

        try {
            new Response('');
            self::fail('a response needs a description');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3800] Response needs a non-empty description.', $e->getMessage());
        }

        try {
            new Response('Ok', headers: ['' => new Header(Schema::string())]);
            self::fail('a header needs a name');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3800] Response needs a non-empty header name.', $e->getMessage());
        }

        $this->expectExceptionObject(InvalidMediaTypeException::named('nope'));

        new Response('Ok', ['nope' => new MediaType()]);
    }

    #[Test]
    public function aHeaderDescriptionIsNotEmpty(): void
    {
        $header = new Header(Schema::integer());

        self::assertFalse($header->required);
        self::assertFalse($header->deprecated);
        self::assertNull($header->description);

        $this->expectExceptionObject(EmptyTextException::in('Header', 'description'));

        new Header(Schema::integer(), '');
    }
}
