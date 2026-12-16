<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

use KaririCode\OpenApi\Attribute as OA;

#[OA\Component(name: 'TreeNode')]
final class Node
{
    public static int $created = 0;

    public ?self $parent = null;

    /** @var list<Node> */
    #[OA\Property(items: self::class)]
    public array $children = [];

    public string $label;

    private string $secret = 'kept out';

    public function secret(): string
    {
        return $this->secret;
    }
}
