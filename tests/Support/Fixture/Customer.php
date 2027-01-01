<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Support\Fixture;

/** Declares again what the class it extends hides. */
final class Customer extends Person
{
    public string $notes = '';

    public string $city = '';
}
