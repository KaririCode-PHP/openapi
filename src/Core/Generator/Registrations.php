<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Generator;

use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Exception\ComponentNameTakenException;
use KaririCode\OpenApi\Exception\SchemaException;

/**
 * The components one run of SchemaGenerator has named and defined. A name
 * is claimed before its schema is built, so a class that refers to itself,
 * directly or through others, gets a reference instead of an endless
 * descent.
 *
 * Preconditions: one instance per generate() call; it is not shared.
 *
 * Thread-safety: mutable; owned by the call that created it.
 *
 * Side effects: none beyond its own state.
 *
 * Example:
 *
 *     $found = new Registrations();
 *     $found->claim('Book', Book::class);    // true: build it now
 *     $found->claim('Book', Book::class);    // false: already claimed
 *     $found->define('Book', $schema);
 *
 * References: JSON Schema 2020-12 core §8.2.3 ($ref); ADR-002.
 *
 * @see https://json-schema.org/draft/2020-12/json-schema-core#name-direct-references-with-ref
 *
 * @internal
 */
final class Registrations
{
    /** @var array<array-key, Schema> component name => schema */
    private array $components = [];

    /** @var array<array-key, string> component name => the PHP type it came from */
    private array $origins = [];

    /**
     * Claims $name for $type: true the first time, false when $type
     * claimed it before.
     *
     * @throws SchemaException when another type claimed $name
     */
    public function claim(string $name, string $type): bool
    {
        $owner = $this->origins[$name] ?? null;

        if ($owner === null) {
            $this->origins[$name] = $type;

            return true;
        }

        return $owner === $type ? false : throw ComponentNameTakenException::claimed(name: $name, owner: $owner, type: $type);
    }

    public function define(string $name, Schema $schema): void
    {
        $this->components[$name] = $schema;
    }

    /** @return array<array-key, Schema> */
    public function components(): array
    {
        return $this->components;
    }

    /** @return array<array-key, string> */
    public function origins(): array
    {
        return $this->origins;
    }
}
