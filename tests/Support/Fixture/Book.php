<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use DateTimeImmutable;
use KaririCode\OpenApi\Attribute as OA;

#[OA\Component(description: 'A book of the catalogue')]
final readonly class Book
{
    /**
     * @param list<Author> $authors
     */
    public function __construct(
        public int $id,
        #[OA\Property(description: 'Title as printed', minLength: 1, maxLength: 200)]
        public string $title,
        public BookStatus $status,
        #[OA\Property(items: Author::class)]
        public array $authors,
        #[OA\Property(name: 'published_at')]
        public ?DateTimeImmutable $publishedAt = null,
        #[OA\Undocumented]
        public ?string $internalNote = null,
    ) {}
}
