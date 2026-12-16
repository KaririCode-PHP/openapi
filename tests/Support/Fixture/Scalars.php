<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use DateTimeInterface;
use KaririCode\OpenApi\Attribute as OA;
use KaririCode\OpenApi\Enum\ScalarType;

final class Scalars
{
    public int $count;

    public float $ratio = 0.5;

    public bool $active = true;

    public ?string $nickname;

    /** @var array<mixed> */
    public array $bag = [];

    public mixed $anything;

    public int|string $code;

    public int|string|null $maybe = null;

    public true $yes = true;

    public false $no = false;

    public null $nothing = null;

    public DateTimeInterface $when;

    /** @var mixed */
    public $untyped;

    public Priority $priority = Priority::Low;

    /** @var list<string>|null */
    #[OA\Property(items: ScalarType::String, description: 'Labels, if any')]
    public ?array $labels = null;

    #[OA\Property(format: 'email', pattern: '^\S+@\S+$', examples: ['ada@example.com'], deprecated: true)]
    public string $email = '';

    #[OA\Property(minimum: 1, maximum: 10)]
    public int $rating = 5;

    #[OA\Property(maxLength: 3)]
    public string $code3 = 'abc';

    #[OA\Property(minLength: 2)]
    public string $code2 = 'ab';
}
