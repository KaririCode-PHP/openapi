<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\PathItem;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\DuplicateParameterException;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\InvalidMethodException;
use KaririCode\OpenApi\Exception\InvalidParameterException;
use KaririCode\OpenApi\Exception\InvalidStatusCodeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Operation::class)]
#[CoversClass(Parameter::class)]
#[CoversClass(PathItem::class)]
final class OperationTest extends TestCase
{
    #[Test]
    public function parametersHaveNamedConstructorsForEachLocation(): void
    {
        $path = Parameter::path('id', Schema::integer(), 'The id');
        $query = Parameter::query('page', Schema::integer(), 'Page', required: true);
        $header = Parameter::header('X-Trace', Schema::string());
        $cookie = Parameter::cookie('session', Schema::string(), required: true);

        self::assertSame([ParameterLocation::Path, true, 'The id'], [$path->in, $path->required, $path->description]);
        self::assertSame([ParameterLocation::Query, true, 'Page'], [$query->in, $query->required, $query->description]);
        self::assertSame([ParameterLocation::Header, false, null], [$header->in, $header->required, $header->description]);
        self::assertSame([ParameterLocation::Cookie, true], [$cookie->in, $cookie->required]);
        self::assertFalse(Parameter::query('q', Schema::string())->required);
        self::assertFalse(Parameter::cookie('c', Schema::string())->required);
        self::assertSame('path id', $path->key());
        self::assertSame('header X-Trace', $header->key());
        self::assertFalse($path->deprecated);
        self::assertTrue(new Parameter('old', ParameterLocation::Query, Schema::string(), deprecated: true)->deprecated);
    }

    #[Test]
    public function aPathParameterMustBeRequired(): void
    {
        $this->expectExceptionObject(InvalidParameterException::pathParameterNotRequired('id'));

        new Parameter('id', ParameterLocation::Path, Schema::integer());
    }

    #[Test]
    public function aParameterNeedsANameAndANonEmptyDescription(): void
    {
        try {
            Parameter::query('', Schema::string());
            self::fail('a parameter needs a name');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3800] Parameter needs a non-empty name.', $e->getMessage());
        }

        $this->expectExceptionObject(EmptyTextException::in('Parameter', 'description'));

        Parameter::query('q', Schema::string(), '');
    }

    #[Test]
    public function anOperationKeepsWhatItIsGiven(): void
    {
        $parameters = [Parameter::path('id', Schema::integer()), Parameter::query('id', Schema::integer())];
        $operation = new Operation(
            operationId: 'books.show',
            summary: 'One book',
            description: 'By id.',
            tags: ['Books'],
            parameters: $parameters,
            responses: [200 => new Response('Ok'), '2XX' => new Response('Fine'), 'default' => new Response('Error'), 599 => new Response('Edge'), 100 => new Response('Low')],
            deprecated: true,
            security: [],
        );

        self::assertSame(['books.show', 'One book', 'By id.', ['Books'], true, []], [$operation->operationId, $operation->summary, $operation->description, $operation->tags, $operation->deprecated, $operation->security]);
        self::assertSame($parameters, $operation->parameters);
        self::assertSame([200, '2XX', 'default', 599, 100], array_keys($operation->responses));
        self::assertNull(new Operation()->security);
        self::assertFalse(new Operation()->deprecated);
        self::assertSame([[], [], []], [new Operation()->tags, new Operation()->parameters, new Operation()->responses]);
    }

    /**
     * @return iterable<string, array{int|string}>
     */
    public static function badStatusKeys(): iterable
    {
        yield 'below 100' => [99];
        yield 'above 599' => [600];
        yield 'lowercase range' => ['2xx'];
        yield 'range of 6' => ['6XX'];
        yield 'word' => ['ok'];
        yield 'padded' => [' 200'];
    }

    #[Test]
    #[DataProvider('badStatusKeys')]
    public function aResponseKeyMustBeAStatusARangeOrDefault(int|string $status): void
    {
        $this->expectExceptionObject(InvalidStatusCodeException::forKey((string) $status));

        new Operation(responses: [$status => new Response('x')]);
    }

    #[Test]
    public function twoParametersCannotShareALocationAndAName(): void
    {
        $this->expectExceptionObject(DuplicateParameterException::named('page', ParameterLocation::Query));

        new Operation(parameters: [Parameter::query('page', Schema::integer()), Parameter::header('page', Schema::integer()), Parameter::query('page', Schema::string())]);
    }

    #[Test]
    public function anOperationRefusesEmptyTexts(): void
    {
        foreach (['operationId', 'summary', 'description'] as $field) {
            try {
                new Operation(...[$field => '']);
                self::fail($field . ' cannot be empty');
            } catch (DocumentException $e) {
                self::assertSame("[OA_3800] Operation needs a non-empty {$field}.", $e->getMessage());
            }
        }

        $this->expectExceptionObject(EmptyTextException::in('Operation', 'tag'));

        new Operation(tags: ['Books', '']);
    }

    #[Test]
    public function aPathItemHoldsOperationsByMethod(): void
    {
        $get = new Operation(summary: 'Get');
        $put = new Operation(summary: 'Put');
        $item = new PathItem(['get' => $get], 'One book', 'By id');
        $more = $item->withOperation(OperationMethod::Put, $put)->withOperation(OperationMethod::Get, $put);

        self::assertSame(['get' => $get], $item->operations);
        self::assertSame(['get' => $put, 'put' => $put], $more->operations);
        self::assertSame(['One book', 'By id'], [$more->summary, $more->description]);
    }

    #[Test]
    public function aPathItemKeyIsAnOpenApiMethod(): void
    {
        $this->expectExceptionObject(InvalidMethodException::named('GET'));

        new PathItem(['GET' => new Operation()]);
    }

    #[Test]
    public function aPathItemRefusesEmptyTexts(): void
    {
        try {
            new PathItem(summary: '');
            self::fail('summary cannot be empty');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3800] PathItem needs a non-empty summary.', $e->getMessage());
        }

        $this->expectExceptionObject(EmptyTextException::in('PathItem', 'description'));

        new PathItem(description: '');
    }
}
