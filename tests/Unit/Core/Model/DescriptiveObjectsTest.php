<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use Closure;
use KaririCode\OpenApi\Core\Model\Contact;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\License;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Core\Model\Text;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\InvalidLicenseException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Info::class)]
#[CoversClass(Contact::class)]
#[CoversClass(License::class)]
#[CoversClass(Server::class)]
#[CoversClass(Tag::class)]
#[CoversClass(Text::class)]
final class DescriptiveObjectsTest extends TestCase
{
    #[Test]
    public function theObjectsKeepWhatTheyAreGiven(): void
    {
        $contact = new Contact('API team', 'https://example.com', 'api@example.com');
        $license = new License('MIT', identifier: 'MIT');
        $info = new Info('Bookstore', '2.0.0', 'Books.', 'All of them.', 'https://example.com/terms', $contact, $license);

        self::assertSame(['Bookstore', '2.0.0', 'Books.', 'All of them.', 'https://example.com/terms'], [$info->title, $info->version, $info->summary, $info->description, $info->termsOfService]);
        self::assertSame($contact, $info->contact);
        self::assertSame($license, $info->license);
        self::assertSame(['API team', 'https://example.com', 'api@example.com'], [$contact->name, $contact->url, $contact->email]);
        self::assertSame('https://example.com/license', new License('Custom', url: 'https://example.com/license')->url);
        self::assertSame(['https://api.example.com', 'Production'], [new Server('https://api.example.com', 'Production')->url, new Server('https://api.example.com', 'Production')->description]);
        self::assertSame(['Books', 'The catalogue.'], [new Tag('Books', 'The catalogue.')->name, new Tag('Books', 'The catalogue.')->description]);
        self::assertNull(new Contact()->name);
    }

    /**
     * @return iterable<string, array{Closure(): object, string}>
     */
    public static function emptyTexts(): iterable
    {
        yield 'info title' => [static fn(): object => new Info('', '1'), 'Info needs a non-empty title.'];
        yield 'info version' => [static fn(): object => new Info('t', ''), 'Info needs a non-empty version.'];
        yield 'info summary' => [static fn(): object => new Info('t', '1', summary: ''), 'Info needs a non-empty summary.'];
        yield 'info description' => [static fn(): object => new Info('t', '1', description: ''), 'Info needs a non-empty description.'];
        yield 'info terms' => [static fn(): object => new Info('t', '1', termsOfService: ''), 'Info needs a non-empty termsOfService.'];
        yield 'contact name' => [static fn(): object => new Contact(name: ''), 'Contact needs a non-empty name.'];
        yield 'contact url' => [static fn(): object => new Contact(url: ''), 'Contact needs a non-empty url.'];
        yield 'contact email' => [static fn(): object => new Contact(email: ''), 'Contact needs a non-empty email.'];
        yield 'license name' => [static fn(): object => new License(''), 'License needs a non-empty name.'];
        yield 'license identifier' => [static fn(): object => new License('MIT', identifier: ''), 'License needs a non-empty identifier.'];
        yield 'license url' => [static fn(): object => new License('MIT', url: ''), 'License needs a non-empty url.'];
        yield 'server url' => [static fn(): object => new Server(''), 'Server needs a non-empty url.'];
        yield 'server description' => [static fn(): object => new Server('/', ''), 'Server needs a non-empty description.'];
        yield 'tag name' => [static fn(): object => new Tag(''), 'Tag needs a non-empty name.'];
        yield 'tag description' => [static fn(): object => new Tag('Books', ''), 'Tag needs a non-empty description.'];
    }

    /**
     * @param Closure(): object $build
     */
    #[Test]
    #[DataProvider('emptyTexts')]
    public function anEmptyTextIsRefused(Closure $build, string $message): void
    {
        $this->expectException(DocumentException::class);
        $this->expectExceptionMessage('[OA_3800] ' . $message);

        $build();
    }

    #[Test]
    public function aLicenseNamesAnIdentifierOrAUrlNotBoth(): void
    {
        $this->expectExceptionObject(InvalidLicenseException::identifierAndUrl());

        new License('MIT', identifier: 'MIT', url: 'https://opensource.org/license/mit');
    }

    #[Test]
    public function textAcceptsWhatIsGivenAndAnAbsentOptional(): void
    {
        Text::required('x', 'Info', 'title');
        Text::optional(null, 'Info', 'summary');
        Text::optional('y', 'Info', 'summary');

        $this->expectExceptionObject(EmptyTextException::in('Info', 'summary'));

        Text::optional('', 'Info', 'summary');
    }
}
