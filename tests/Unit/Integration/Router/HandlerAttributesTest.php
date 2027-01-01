<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Integration\Router;

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Integration\Router\HandlerAttributes;
use KaririCode\OpenApi\Tests\Support\Fixture\Book;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\BookController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\InternalController;
use KaririCode\OpenApi\Tests\Support\Fixture\Http\ReportHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(HandlerAttributes::class)]
final class HandlerAttributesTest extends TestCase
{
    #[Test]
    public function aControllerMethodGivesItsAttributesAndItsClassesTags(): void
    {
        $attributes = HandlerAttributes::of([BookController::class, 'index']);

        self::assertFalse($attributes->undocumented);
        self::assertSame('Books', $attributes->operation?->summary);
        self::assertSame(['Books', 'Catalogue'], $attributes->tags);
        self::assertSame(['page', 'status', 'X-Request-Id'], array_map(static fn(OA\Parameter $parameter): string => $parameter->name, $attributes->parameters));
        self::assertCount(1, $attributes->responses);
        self::assertSame(Book::class, $attributes->responses[0]->type);
        self::assertNull($attributes->requestBody);
    }

    #[Test]
    public function aStringNamingAMethodReadsTheSameAttributes(): void
    {
        $attributes = HandlerAttributes::of(BookController::class . '::store');

        self::assertSame('addBook', $attributes->operation?->operationId);
        self::assertSame(Book::class, $attributes->requestBody?->type);
        self::assertSame([201], array_map(static fn(OA\Response $response): int|string => $response->status, $attributes->responses));
    }

    #[Test]
    public function anInvokableClassIsReadFromItsInvokeMethod(): void
    {
        $attributes = HandlerAttributes::of(ReportHandler::class);

        self::assertSame('The daily report', $attributes->operation?->summary);
        self::assertSame([], $attributes->tags);
        self::assertSame('By name', HandlerAttributes::of([ReportHandler::class, 'byName'])->operation?->summary);
    }

    #[Test]
    public function aClosureIsReadDirectly(): void
    {
        $attributes = HandlerAttributes::of(#[OA\Operation(summary: 'Inline')] #[OA\Response(204, 'Done')] static fn(): null => null);

        self::assertSame('Inline', $attributes->operation?->summary);
        self::assertSame([204], array_map(static fn(OA\Response $response): int|string => $response->status, $attributes->responses));
        self::assertSame([], $attributes->tags);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aClosureMadeFromAMethodIsReadWithItsClass(): void
    {
        self::assertTrue(HandlerAttributes::of(new InternalController()->flush(...))->undocumented);
        self::assertTrue(HandlerAttributes::of(new BookController()->health(...))->undocumented);
        self::assertEquals(HandlerAttributes::of([BookController::class, 'index']), HandlerAttributes::of(new BookController()->index(...)));
        self::assertFalse(HandlerAttributes::of(InternalController::anonymous())->undocumented, 'an anonymous closure carries its own attributes');
    }

    #[Test]
    public function undocumentedIsReadFromTheMethodOrTheClass(): void
    {
        self::assertTrue(HandlerAttributes::of([BookController::class, 'health'])->undocumented);
        self::assertTrue(HandlerAttributes::of([InternalController::class, 'flush'])->undocumented);
        self::assertTrue(HandlerAttributes::of(#[OA\Undocumented] static fn(): null => null)->undocumented);
        self::assertFalse(HandlerAttributes::of(static fn(): null => null)->undocumented);
        self::assertFalse(HandlerAttributes::of([BookController::class, 'health'])->unreadable);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aHandlerThatCannotBeReadSaysSoAndHoldsNothing(): void
    {
        foreach ([['No\\Such\\Controller', 'show'], [BookController::class, 'missing'], 'No\\Such\\Handler', 'App\\Handler@show', BookController::class . '::index::extra', 'books.show'] as $handler) {
            $attributes = HandlerAttributes::of($handler);

            self::assertTrue($attributes->unreadable);
            self::assertFalse($attributes->undocumented);
            self::assertNull($attributes->operation);
            self::assertNull($attributes->requestBody);
            self::assertSame([[], [], []], [$attributes->responses, $attributes->parameters, $attributes->tags]);
        }
    }
}
