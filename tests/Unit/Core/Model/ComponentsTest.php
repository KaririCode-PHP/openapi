<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use KaririCode\OpenApi\Core\Model\Components;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidComponentNameException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Components::class)]
final class ComponentsTest extends TestCase
{
    #[Test]
    public function componentsAreAddedByName(): void
    {
        $components = new Components()
            ->withSchema('Book', Schema::string())
            ->withSchema('Author', Schema::integer())
            ->withSecurityScheme('bearer', SecurityScheme::bearer())
            ->withSecurityScheme('tls', SecurityScheme::mutualTls());

        self::assertEquals(['Book' => Schema::string(), 'Author' => Schema::integer()], $components->schemas);
        self::assertEquals(['bearer' => SecurityScheme::bearer(), 'tls' => SecurityScheme::mutualTls()], $components->securitySchemes);
    }

    #[Test]
    public function addingTheSameDefinitionAgainChangesNothing(): void
    {
        $components = new Components(['Book' => Schema::string()], ['bearer' => SecurityScheme::bearer()]);

        self::assertSame($components, $components->withSchema('Book', Schema::string()));
        self::assertSame($components, $components->withSecurityScheme('bearer', SecurityScheme::bearer()));
    }

    #[Test]
    public function aNameHoldsOneSchema(): void
    {
        $this->expectExceptionObject(ComponentConflictException::schemaDefinedTwice('Book'));

        new Components(['Book' => Schema::string()])->withSchema('Book', Schema::integer());
    }

    #[Test]
    public function aNameHoldsOneSecurityScheme(): void
    {
        $this->expectExceptionObject(ComponentConflictException::securitySchemeDefinedTwice('auth'));

        new Components(securitySchemes: ['auth' => SecurityScheme::bearer()])->withSecurityScheme('auth', SecurityScheme::mutualTls());
    }

    #[Test]
    public function namesFollowTheComponentRule(): void
    {
        try {
            new Components(['Book List' => Schema::string()]);
            self::fail('a schema name with a space must fail');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3801] Component name "Book List" must match ^[a-zA-Z0-9.\-_]+$.', $e->getMessage());
        }

        $this->expectExceptionObject(InvalidComponentNameException::named('a/b'));

        new Components()->withSecurityScheme('a/b', SecurityScheme::bearer());
    }
}
