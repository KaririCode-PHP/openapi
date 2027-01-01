<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Exception;

use JsonException;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\AmbiguousPathException;
use KaririCode\OpenApi\Exception\ComponentConflictException;
use KaririCode\OpenApi\Exception\ComponentNameTakenException;
use KaririCode\OpenApi\Exception\DuplicateOperationException;
use KaririCode\OpenApi\Exception\DuplicateOperationIdException;
use KaririCode\OpenApi\Exception\DuplicateParameterException;
use KaririCode\OpenApi\Exception\DuplicateResponseException;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\InvalidComponentNameException;
use KaririCode\OpenApi\Exception\InvalidJsonValueException;
use KaririCode\OpenApi\Exception\InvalidLicenseException;
use KaririCode\OpenApi\Exception\InvalidMediaTypeException;
use KaririCode\OpenApi\Exception\InvalidMethodException;
use KaririCode\OpenApi\Exception\InvalidParameterException;
use KaririCode\OpenApi\Exception\InvalidPathException;
use KaririCode\OpenApi\Exception\InvalidSchemaException;
use KaririCode\OpenApi\Exception\InvalidSecuritySchemeException;
use KaririCode\OpenApi\Exception\InvalidStatusCodeException;
use KaririCode\OpenApi\Exception\ItemsOnNonArrayException;
use KaririCode\OpenApi\Exception\OaCode;
use KaririCode\OpenApi\Exception\OpenApiException;
use KaririCode\OpenApi\Exception\PathParameterMismatchException;
use KaririCode\OpenApi\Exception\UnencodableDocumentException;
use KaririCode\OpenApi\Exception\UnknownSecuritySchemeException;
use KaririCode\OpenApi\Exception\UnknownTypeException;
use KaririCode\OpenApi\Exception\UnreadableHandlerException;
use KaririCode\OpenApi\Exception\UnresolvedReferenceException;
use KaririCode\OpenApi\Exception\UnsupportedTypeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Each named constructor of each final exception: its code, its family,
 * its message and its typed data (KaririCode Specification 4.8.1 §8.4,
 * ADR-007). A message states the rule and repeats no value it was given
 * (E-047).
 */
#[CoversClass(EmptyTextException::class)]
#[CoversClass(InvalidComponentNameException::class)]
#[CoversClass(InvalidPathException::class)]
#[CoversClass(InvalidStatusCodeException::class)]
#[CoversClass(InvalidMediaTypeException::class)]
#[CoversClass(InvalidParameterException::class)]
#[CoversClass(InvalidSecuritySchemeException::class)]
#[CoversClass(InvalidSchemaException::class)]
#[CoversClass(InvalidJsonValueException::class)]
#[CoversClass(InvalidLicenseException::class)]
#[CoversClass(InvalidMethodException::class)]
#[CoversClass(DuplicateOperationException::class)]
#[CoversClass(DuplicateOperationIdException::class)]
#[CoversClass(AmbiguousPathException::class)]
#[CoversClass(PathParameterMismatchException::class)]
#[CoversClass(DuplicateParameterException::class)]
#[CoversClass(DuplicateResponseException::class)]
#[CoversClass(UnreadableHandlerException::class)]
#[CoversClass(ComponentConflictException::class)]
#[CoversClass(UnresolvedReferenceException::class)]
#[CoversClass(UnknownSecuritySchemeException::class)]
#[CoversClass(UnencodableDocumentException::class)]
#[CoversClass(UnknownTypeException::class)]
#[CoversClass(UnsupportedTypeException::class)]
#[CoversClass(ComponentNameTakenException::class)]
#[CoversClass(ItemsOnNonArrayException::class)]
#[CoversClass(OaCode::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): OpenApiException, OaCode, class-string, string, array<string, mixed>}> */
    public static function constructors(): iterable
    {
        yield 'EmptyTextException::in' => [static fn(): OpenApiException => EmptyTextException::in(object: 'Info', field: 'title'), OaCode::EmptyText, Configuration::class, '[OA_3800] Info needs a non-empty title.', ['object' => 'Info', 'field' => 'title']];
        yield 'InvalidComponentNameException::named' => [static fn(): OpenApiException => InvalidComponentNameException::named(name: 'Book List'), OaCode::InvalidComponentName, Configuration::class, '[OA_3801] Component name "Book List" must match ^[a-zA-Z0-9.\\-_]+$.', ['name' => 'Book List']];
        yield 'InvalidPathException::notATemplate' => [static fn(): OpenApiException => InvalidPathException::notATemplate(path: '/books/{id}'), OaCode::InvalidPath, Configuration::class, '[OA_3802] Path "/books/{id}" must start with "/" and write each parameter as {name}, with no other "{" or "}".', ['path' => '/books/{id}']];
        yield 'InvalidPathException::parameterNamedTwice' => [static fn(): OpenApiException => InvalidPathException::parameterNamedTwice(path: '/books/{id}', parameter: 'id'), OaCode::InvalidPath, Configuration::class, '[OA_3802] Path "/books/{id}" names the parameter "id" twice.', ['path' => '/books/{id}', 'parameter' => 'id']];
        yield 'InvalidStatusCodeException::forKey' => [static fn(): OpenApiException => InvalidStatusCodeException::forKey(key: '600'), OaCode::InvalidStatusCode, Configuration::class, '[OA_3803] Response key "600" must be a status code from 100 to 599, a range from 1XX to 5XX, or default.', ['key' => '600']];
        yield 'InvalidMediaTypeException::named' => [static fn(): OpenApiException => InvalidMediaTypeException::named(mediaType: 'json'), OaCode::InvalidMediaType, Configuration::class, '[OA_3804] Media type "json" must read type/subtype, such as application/json.', ['mediaType' => 'json']];
        yield 'InvalidParameterException::pathParameterNotRequired' => [static fn(): OpenApiException => InvalidParameterException::pathParameterNotRequired(name: 'Book List'), OaCode::InvalidParameter, Configuration::class, '[OA_3805] Path parameter "Book List" must be required: a path template always fills it.', ['name' => 'Book List']];
        yield 'InvalidSecuritySchemeException::apiKeyInPath' => [static fn(): OpenApiException => InvalidSecuritySchemeException::apiKeyInPath(), OaCode::InvalidSecurityScheme, Configuration::class, '[OA_3806] Security scheme: an API key travels in a query parameter, a header or a cookie, not in the path.', []];
        yield 'InvalidSecuritySchemeException::withoutFlows' => [static fn(): OpenApiException => InvalidSecuritySchemeException::withoutFlows(), OaCode::InvalidSecurityScheme, Configuration::class, '[OA_3806] Security scheme: an oauth2 scheme needs at least one flow.', []];
        yield 'InvalidSecuritySchemeException::unknownFlow' => [static fn(): OpenApiException => InvalidSecuritySchemeException::unknownFlow(flow: 'device'), OaCode::InvalidSecurityScheme, Configuration::class, '[OA_3806] Security scheme: OAuth flow "device" is not implicit, password, clientCredentials or authorizationCode.', ['flow' => 'device']];
        yield 'InvalidSecuritySchemeException::flowWithoutAuthorizationUrl' => [static fn(): OpenApiException => InvalidSecuritySchemeException::flowWithoutAuthorizationUrl(flow: 'device'), OaCode::InvalidSecurityScheme, Configuration::class, '[OA_3806] Security scheme: the device flow needs an authorizationUrl.', ['flow' => 'device']];
        yield 'InvalidSecuritySchemeException::flowWithoutTokenUrl' => [static fn(): OpenApiException => InvalidSecuritySchemeException::flowWithoutTokenUrl(flow: 'device'), OaCode::InvalidSecurityScheme, Configuration::class, '[OA_3806] Security scheme: the device flow needs a tokenUrl.', ['flow' => 'device']];
        yield 'InvalidSchemaException::requiredNotDefined' => [static fn(): OpenApiException => InvalidSchemaException::requiredNotDefined(property: 'isbn'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword required names "isbn", which properties does not define.', ['keyword' => 'required', 'property' => 'isbn']];
        yield 'InvalidSchemaException::emptyEnum' => [static fn(): OpenApiException => InvalidSchemaException::emptyEnum(), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword enum needs at least one value.', ['keyword' => 'enum']];
        yield 'InvalidSchemaException::emptyComposition' => [static fn(): OpenApiException => InvalidSchemaException::emptyComposition(keyword: 'minLength'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minLength needs at least one schema.', ['keyword' => 'minLength']];
        yield 'InvalidSchemaException::emptyText' => [static fn(): OpenApiException => InvalidSchemaException::emptyText(keyword: 'minLength'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minLength needs a non-empty text.', ['keyword' => 'minLength']];
        yield 'InvalidSchemaException::notFinite' => [static fn(): OpenApiException => InvalidSchemaException::notFinite(keyword: 'minLength'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minLength must be a finite number.', ['keyword' => 'minLength']];
        yield 'InvalidSchemaException::multipleOfNotPositive' => [static fn(): OpenApiException => InvalidSchemaException::multipleOfNotPositive(), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword multipleOf must be above 0.', ['keyword' => 'multipleOf']];
        yield 'InvalidSchemaException::negative' => [static fn(): OpenApiException => InvalidSchemaException::negative(keyword: 'minLength'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minLength must be 0 or more.', ['keyword' => 'minLength']];
        yield 'InvalidSchemaException::lowerPastUpper' => [static fn(): OpenApiException => InvalidSchemaException::lowerPastUpper(keyword: 'minLength'), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minLength must not pass the upper bound.', ['keyword' => 'minLength']];
        yield 'InvalidSchemaException::minimumPastMaximum' => [static fn(): OpenApiException => InvalidSchemaException::minimumPastMaximum(), OaCode::InvalidSchema, Configuration::class, '[OA_3807] Schema keyword minimum must not pass the maximum.', ['keyword' => 'minimum']];
        yield 'InvalidJsonValueException::inKeyword' => [static fn(): OpenApiException => InvalidJsonValueException::inKeyword(keyword: 'minLength'), OaCode::InvalidJsonValue, Configuration::class, '[OA_3808] Schema keyword minLength holds a value JSON cannot carry: only null, booleans, finite numbers, strings and arrays of them.', ['keyword' => 'minLength']];
        yield 'InvalidLicenseException::identifierAndUrl' => [static fn(): OpenApiException => InvalidLicenseException::identifierAndUrl(), OaCode::InvalidLicense, Configuration::class, '[OA_3809] A license sets an SPDX identifier or a URL, not both.', []];
        yield 'InvalidMethodException::named' => [static fn(): OpenApiException => InvalidMethodException::named(method: 'GET'), OaCode::InvalidMethod, Configuration::class, '[OA_3810] Operation key "GET" is not an OpenAPI method: get, put, post, delete, options, head, patch or trace.', ['method' => 'GET']];
        yield 'DuplicateOperationException::on' => [static fn(): OpenApiException => DuplicateOperationException::on(path: '/books/{id}', method: OperationMethod::Get), OaCode::DuplicateOperation, Configuration::class, '[OA_3820] Path "/books/{id}" already has a get operation.', ['path' => '/books/{id}', 'method' => OperationMethod::Get]];
        yield 'DuplicateOperationIdException::named' => [static fn(): OpenApiException => DuplicateOperationIdException::named(operationId: 'books.list'), OaCode::DuplicateOperationId, Configuration::class, '[OA_3821] operationId "books.list" is used by two operations; it must be unique in the document.', ['operationId' => 'books.list']];
        yield 'AmbiguousPathException::between' => [static fn(): OpenApiException => AmbiguousPathException::between(path: '/books/{id}', other: '/books/{slug}'), OaCode::AmbiguousPath, Configuration::class, '[OA_3822] Paths "/books/{id}" and "/books/{slug}" differ only in parameter names, so OpenAPI reads them as one path.', ['path' => '/books/{id}', 'other' => '/books/{slug}']];
        yield 'PathParameterMismatchException::undeclared' => [static fn(): OpenApiException => PathParameterMismatchException::undeclared(path: '/books/{id}', parameter: 'id'), OaCode::PathParameterMismatch, Configuration::class, '[OA_3823] Path "/books/{id}" names the parameter "id" in its template, and an operation of it declares no path parameter of that name.', ['path' => '/books/{id}', 'parameter' => 'id']];
        yield 'PathParameterMismatchException::notInTemplate' => [static fn(): OpenApiException => PathParameterMismatchException::notInTemplate(path: '/books/{id}', parameter: 'id'), OaCode::PathParameterMismatch, Configuration::class, '[OA_3823] Path "/books/{id}" has an operation that declares the path parameter "id", which its template does not name.', ['path' => '/books/{id}', 'parameter' => 'id']];
        yield 'DuplicateResponseException::mediaTypeTwice' => [static fn(): OpenApiException => DuplicateResponseException::mediaTypeTwice(status: 200, mediaType: 'text/csv'), OaCode::DuplicateResponse, Configuration::class, '[OA_3829] Status "200" has two bodies of "text/csv".', ['status' => '200']];
        yield 'DuplicateResponseException::withoutBodyTwice' => [static fn(): OpenApiException => DuplicateResponseException::withoutBodyTwice(status: 204), OaCode::DuplicateResponse, Configuration::class, '[OA_3829] Status "204" has two responses without a body.', ['status' => '204']];
        yield 'DuplicateResponseException::descriptionsDiffer' => [static fn(): OpenApiException => DuplicateResponseException::descriptionsDiffer(status: '4XX'), OaCode::DuplicateResponse, Configuration::class, '[OA_3829] Status "4XX" has two descriptions; give its responses the same one.', ['status' => '4XX']];
        yield 'UnreadableHandlerException::ofRoute' => [static fn(): OpenApiException => UnreadableHandlerException::ofRoute(pattern: '/cache/flush'), OaCode::UnreadableHandler, Configuration::class, '[OA_3830] The handler of route "/cache/flush" names no class that can be loaded, or no method of it.', ['pattern' => '/cache/flush']];
        yield 'DuplicateParameterException::named' => [static fn(): OpenApiException => DuplicateParameterException::named(name: 'Book List', location: ParameterLocation::Query), OaCode::DuplicateParameter, Configuration::class, '[OA_3824] Parameter "Book List" in query is listed twice.', ['name' => 'Book List', 'location' => ParameterLocation::Query]];
        yield 'ComponentConflictException::schemaDefinedTwice' => [static fn(): OpenApiException => ComponentConflictException::schemaDefinedTwice(name: 'Book List'), OaCode::ComponentConflict, Configuration::class, '[OA_3825] Schema "Book List" is defined twice; a name holds one definition.', ['name' => 'Book List']];
        yield 'ComponentConflictException::securitySchemeDefinedTwice' => [static fn(): OpenApiException => ComponentConflictException::securitySchemeDefinedTwice(name: 'Book List'), OaCode::ComponentConflict, Configuration::class, '[OA_3825] Security scheme "Book List" is defined twice; a name holds one definition.', ['name' => 'Book List']];
        yield 'ComponentConflictException::tagDefinedTwice' => [static fn(): OpenApiException => ComponentConflictException::tagDefinedTwice(name: 'Book List'), OaCode::ComponentConflict, Configuration::class, '[OA_3825] Tag "Book List" is defined twice; a name holds one definition.', ['name' => 'Book List']];
        yield 'UnresolvedReferenceException::named' => [static fn(): OpenApiException => UnresolvedReferenceException::named(name: 'Book List'), OaCode::UnresolvedReference, Configuration::class, '[OA_3826] Schema reference "Book List" names no schema in components.', ['name' => 'Book List']];
        yield 'UnknownSecuritySchemeException::named' => [static fn(): OpenApiException => UnknownSecuritySchemeException::named(name: 'Book List'), OaCode::UnknownSecurityScheme, Configuration::class, '[OA_3827] Security requirement "Book List" names no security scheme in components.', ['name' => 'Book List']];
        yield 'UnencodableDocumentException::from' => [static fn(): OpenApiException => UnencodableDocumentException::from(previous: new JsonException('Malformed UTF-8 characters', JSON_ERROR_UTF8)), OaCode::Unencodable, Configuration::class, '[OA_3828] The document cannot be written as JSON, such as for a text that is not UTF-8; the previous exception names the JSON error.', ['jsonError' => JSON_ERROR_UTF8]];
        yield 'UnknownTypeException::named' => [static fn(): OpenApiException => UnknownTypeException::named(type: 'OrderItem'), OaCode::UnknownType, Configuration::class, '[OA_3840] Type "OrderItem" is neither a PHP built-in type nor a loaded class or enum.', ['type' => 'OrderItem']];
        yield 'UnsupportedTypeException::forCode' => [static fn(): OpenApiException => UnsupportedTypeException::forCode(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: it is code, not data.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forClosure' => [static fn(): OpenApiException => UnsupportedTypeException::forClosure(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: a closure is code, not data.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forIterable' => [static fn(): OpenApiException => UnsupportedTypeException::forIterable(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: an iterable may be a generator, which yields its values once.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forObject' => [static fn(): OpenApiException => UnsupportedTypeException::forObject(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: an object of no named class has no properties to read.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forInterface' => [static fn(): OpenApiException => UnsupportedTypeException::forInterface(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: an interface names no properties to read.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forPureEnum' => [static fn(): OpenApiException => UnsupportedTypeException::forPureEnum(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: a pure enum has no value JSON can carry; give it a backing type.', ['where' => 'Book::$cover']];
        yield 'UnsupportedTypeException::forIntersection' => [static fn(): OpenApiException => UnsupportedTypeException::forIntersection(where: 'Book::$cover'), OaCode::UnsupportedType, Configuration::class, '[OA_3841] "Book::$cover" has no JSON Schema: an intersection type names no single shape.', ['where' => 'Book::$cover']];
        yield 'ComponentNameTakenException::claimed' => [static fn(): OpenApiException => ComponentNameTakenException::claimed(name: 'Book List', owner: 'CatalogItem', type: 'OrderItem'), OaCode::ComponentNameTaken, Configuration::class, '[OA_3842] Component name "Book List" belongs to "CatalogItem"; give "OrderItem" another one with #[Component(name: ...)].', ['name' => 'Book List', 'owner' => 'CatalogItem', 'type' => 'OrderItem']];
        yield 'ItemsOnNonArrayException::onProperty' => [static fn(): OpenApiException => ItemsOnNonArrayException::onProperty(property: 'isbn'), OaCode::ItemsOnNonArray, Configuration::class, '[OA_3843] Property "isbn" declares items but is not an array.', ['property' => 'isbn']];
    }

    /**
     * @param \Closure(): OpenApiException $build
     * @param class-string $family
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('constructors')]
    public function eachNamedConstructorCarriesItsCodeFamilyMessageAndData(\Closure $build, OaCode $code, string $family, string $message, array $data): void
    {
        $exception = $build();

        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, (new ReflectionProperty($exception, $property))->getValue($exception), $property);
        }
    }
}
