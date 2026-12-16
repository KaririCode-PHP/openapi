<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture\Http;

use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Enum\ScalarType;
use KaririCode\OpenApi\Tests\Support\Fixture\Book;
use KaririCode\OpenApi\Tests\Support\Fixture\BookStatus;

#[OA\Tag('Books')]
#[OA\Tag('Catalogue')]
final class BookController
{
    #[OA\Operation(summary: 'Books', description: 'A page of the catalogue.', tags: ['Public', 'Books'], security: [])]
    #[OA\Parameter('page', type: ScalarType::Integer, description: 'Page, from 1')]
    #[OA\Parameter('status', type: BookStatus::class)]
    #[OA\Parameter('X-Request-Id', ParameterLocation::Header, required: true)]
    #[OA\Response(200, 'A page of books', Book::class, list: true)]
    public function index(): void {}

    #[OA\Operation(summary: 'One book')]
    #[OA\Parameter('id', ParameterLocation::Path, ScalarType::Integer, description: 'The book id')]
    #[OA\Response(200, 'The book', Book::class)]
    #[OA\Response(404, 'No such book')]
    #[OA\Response('default', 'Unexpected error', ScalarType::String, contentType: 'text/plain')]
    public function show(int $id): void {}

    #[OA\Operation(operationId: 'addBook', deprecated: true, security: ['bearer', 'key'])]
    #[OA\RequestBody(Book::class, description: 'The book to add')]
    #[OA\Response(201, 'Created', Book::class)]
    public function store(): void {}

    #[OA\RequestBody(ScalarType::String, list: true, contentType: 'text/csv', required: false)]
    public function import(): void {}

    #[OA\Operation(tags: ['Books', 'Stock'])]
    public function stock(): void {}

    #[OA\Undocumented]
    public function health(): void {}
}
