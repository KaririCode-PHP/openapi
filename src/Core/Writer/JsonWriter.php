<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Writer;

use Generator;
use JsonException;
use KaririCode\OpenApi\Core\Model\Components;
use KaririCode\OpenApi\Core\Model\Contact;
use KaririCode\OpenApi\Core\Model\Header;
use KaririCode\OpenApi\Core\Model\Info;
use KaririCode\OpenApi\Core\Model\License;
use KaririCode\OpenApi\Core\Model\MediaType;
use KaririCode\OpenApi\Core\Model\OAuthFlow;
use KaririCode\OpenApi\Core\Model\Operation;
use KaririCode\OpenApi\Core\Model\Parameter;
use KaririCode\OpenApi\Core\Model\PathItem;
use KaririCode\OpenApi\Core\Model\RequestBody;
use KaririCode\OpenApi\Core\Model\Response;
use KaririCode\OpenApi\Core\Model\Schema;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Core\Model\Server;
use KaririCode\OpenApi\Core\Model\Tag;
use KaririCode\OpenApi\Document;
use KaririCode\OpenApi\Enum\OperationMethod;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\UnencodableDocumentException;
use KaririCode\OpenApi\Exception\UnknownSecuritySchemeException;
use KaririCode\OpenApi\Exception\UnresolvedReferenceException;
use stdClass;

/**
 * Writes a Document as OpenAPI 3.1 JSON. The same document always gives
 * the same bytes: fields in the order the specification lists them,
 * schema keywords in one fixed order, paths and responses in the order
 * they were added, components sorted by name. A field that holds nothing
 * is left out; a map that must be an object is written {} when it is
 * empty.
 *
 * Before it writes, it resolves what Document cannot check while the
 * document grows: every schema reference names a schema of the components
 * (OA_3826), and every security requirement names a security scheme
 * (OA_3827).
 *
 * Preconditions: texts are UTF-8; one that is not fails with OA_3828
 * instead of being changed.
 *
 * Thread-safety: immutable; one writer can write any number of documents.
 *
 * Side effects: none; the caller decides where the JSON goes.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Writer\JsonWriter;
 * use KaririCode\OpenApi\Document;
 *
 * $document = new Document(new Info('Bookstore API', '1.0.0'));
 * $file = sys_get_temp_dir() . '/openapi.json';
 * file_put_contents($file, new JsonWriter()->write($document));
 *
 * assert(json_decode((string) file_get_contents($file), true)['openapi'] === '3.1.2');
 * unlink($file);
 * ```
 *
 * References: OpenAPI Specification 3.1.2 (field order of each object);
 * RFC 8259 (JSON); ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html
 *
 * @api
 */
final readonly class JsonWriter
{
    private const int FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;

    /** JSON Schema keywords in the order they are written. */
    private const array KEYWORDS = [
        '$ref', 'title', 'description', 'type', 'format', 'enum', 'default', 'examples',
        'multipleOf', 'minimum', 'exclusiveMinimum', 'maximum', 'exclusiveMaximum',
        'minLength', 'maxLength', 'pattern', 'items', 'minItems', 'maxItems', 'uniqueItems',
        'properties', 'required', 'additionalProperties', 'allOf', 'anyOf', 'oneOf',
        'deprecated', 'readOnly', 'writeOnly',
    ];

    /** @param bool $pretty indent with four spaces and break lines, or write one line */
    public function __construct(
        public bool $pretty = true,
    ) {}

    /**
     * @throws DocumentException when a reference or a security requirement resolves to nothing, or a text is not UTF-8
     */
    public function write(Document $document): string
    {
        self::checkReferences($document);
        self::checkSecurity($document);
        $tree = self::document($document);

        try {
            return $this->pretty ? json_encode($tree, self::FLAGS | JSON_PRETTY_PRINT) : json_encode($tree, self::FLAGS);
        } catch (JsonException $e) {
            throw UnencodableDocumentException::from($e);
        }
    }

    /**
     * @throws DocumentException when a schema refers to a component the document does not define
     */
    private static function checkReferences(Document $document): void
    {
        foreach (self::schemasOf($document) as $schema) {
            foreach ($schema->references() as $name) {
                if (!isset($document->components->schemas[$name])) {
                    throw UnresolvedReferenceException::named($name);
                }
            }
        }
    }

    /**
     * @throws DocumentException when a requirement names a scheme the document does not define
     */
    private static function checkSecurity(Document $document): void
    {
        $lists = [$document->security];

        foreach ($document->paths as $item) {
            foreach ($item->operations as $operation) {
                $lists[] = $operation->security ?? [];
            }
        }

        foreach (array_merge(...$lists) as $requirement) {
            foreach (array_keys($requirement->schemes) as $name) {
                if (!isset($document->components->securitySchemes[$name])) {
                    throw UnknownSecuritySchemeException::named((string) $name);
                }
            }
        }
    }

    /**
     * @return Generator<int, Schema>
     */
    private static function schemasOf(Document $document): Generator
    {
        foreach ($document->components->schemas as $schema) {
            yield $schema;
        }

        foreach ($document->paths as $item) {
            foreach ($item->operations as $operation) {
                yield from self::operationSchemas($operation);
            }
        }
    }

    /**
     * @return Generator<int, Schema>
     */
    private static function operationSchemas(Operation $operation): Generator
    {
        foreach ($operation->parameters as $parameter) {
            yield $parameter->schema;
        }

        yield from self::contentSchemas($operation->requestBody->content ?? []);

        foreach ($operation->responses as $response) {
            yield from self::contentSchemas($response->content);

            foreach ($response->headers as $header) {
                yield $header->schema;
            }
        }
    }

    /**
     * @param array<string, MediaType> $content
     *
     * @return Generator<int, Schema>
     */
    private static function contentSchemas(array $content): Generator
    {
        foreach ($content as $mediaType) {
            if ($mediaType->schema !== null) {
                yield $mediaType->schema;
            }
        }
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function document(Document $document): array|stdClass
    {
        $components = $document->components;

        return self::object([
            'openapi' => Document::OPENAPI,
            'info' => self::info($document->info),
            'servers' => $document->servers === [] ? null : array_map(self::server(...), $document->servers),
            'paths' => self::paths($document->paths),
            'components' => $components->schemas === [] && $components->securitySchemes === [] ? null : self::components($components),
            'security' => $document->security === [] ? null : array_map(self::requirement(...), $document->security),
            'tags' => $document->tags === [] ? null : array_map(self::tag(...), $document->tags),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function info(Info $info): array|stdClass
    {
        return self::object([
            'title' => $info->title,
            'summary' => $info->summary,
            'description' => $info->description,
            'termsOfService' => $info->termsOfService,
            'contact' => $info->contact === null ? null : self::contact($info->contact),
            'license' => $info->license === null ? null : self::license($info->license),
            'version' => $info->version,
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function contact(Contact $contact): array|stdClass
    {
        return self::object(['name' => $contact->name, 'url' => $contact->url, 'email' => $contact->email]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function license(License $license): array|stdClass
    {
        return self::object(['name' => $license->name, 'identifier' => $license->identifier, 'url' => $license->url]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function server(Server $server): array|stdClass
    {
        return self::object(['url' => $server->url, 'description' => $server->description]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function tag(Tag $tag): array|stdClass
    {
        return self::object(['name' => $tag->name, 'description' => $tag->description]);
    }

    /**
     * @param array<string, PathItem> $paths
     *
     * @return array<array-key, mixed>|stdClass
     */
    private static function paths(array $paths): array|stdClass
    {
        return self::map(array_map(self::pathItem(...), $paths));
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function pathItem(PathItem $item): array|stdClass
    {
        $fields = ['summary' => $item->summary, 'description' => $item->description];

        foreach (OperationMethod::cases() as $method) {
            $operation = $item->operations[$method->value] ?? null;
            $fields[$method->value] = $operation === null ? null : self::operation($operation);
        }

        return self::object($fields);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function operation(Operation $operation): array|stdClass
    {
        return self::object([
            'tags' => $operation->tags === [] ? null : $operation->tags,
            'summary' => $operation->summary,
            'description' => $operation->description,
            'operationId' => $operation->operationId,
            'parameters' => $operation->parameters === [] ? null : array_map(self::parameter(...), $operation->parameters),
            'requestBody' => $operation->requestBody === null ? null : self::requestBody($operation->requestBody),
            'responses' => $operation->responses === [] ? null : self::map(array_map(self::response(...), $operation->responses)),
            'deprecated' => $operation->deprecated ? true : null,
            'security' => $operation->security === null ? null : array_map(self::requirement(...), $operation->security),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function parameter(Parameter $parameter): array|stdClass
    {
        return self::object([
            'name' => $parameter->name,
            'in' => $parameter->in->value,
            'description' => $parameter->description,
            'required' => $parameter->required ? true : null,
            'deprecated' => $parameter->deprecated ? true : null,
            'schema' => self::schema($parameter->schema),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function requestBody(RequestBody $body): array|stdClass
    {
        return self::object([
            'description' => $body->description,
            'content' => self::map(array_map(self::mediaType(...), $body->content)),
            'required' => $body->required ? true : null,
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function response(Response $response): array|stdClass
    {
        return self::object([
            'description' => $response->description,
            'headers' => $response->headers === [] ? null : self::map(array_map(self::header(...), $response->headers)),
            'content' => $response->content === [] ? null : self::map(array_map(self::mediaType(...), $response->content)),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function header(Header $header): array|stdClass
    {
        return self::object([
            'description' => $header->description,
            'required' => $header->required ? true : null,
            'deprecated' => $header->deprecated ? true : null,
            'schema' => self::schema($header->schema),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function mediaType(MediaType $mediaType): array|stdClass
    {
        return self::object(['schema' => $mediaType->schema === null ? null : self::schema($mediaType->schema)]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function components(Components $components): array|stdClass
    {
        $schemas = $components->schemas;
        $schemes = $components->securitySchemes;
        ksort($schemas, SORT_STRING);
        ksort($schemes, SORT_STRING);

        return self::object([
            'schemas' => $schemas === [] ? null : self::map(array_map(self::schema(...), $schemas)),
            'securitySchemes' => $schemes === [] ? null : self::map(array_map(self::securityScheme(...), $schemes)),
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function securityScheme(SecurityScheme $scheme): array|stdClass
    {
        return self::object([
            'type' => $scheme->type,
            'description' => $scheme->description,
            'name' => $scheme->name,
            'in' => $scheme->in?->value,
            'scheme' => $scheme->scheme,
            'bearerFormat' => $scheme->bearerFormat,
            'flows' => $scheme->flows === [] ? null : self::map(array_map(self::flow(...), $scheme->flows)),
            'openIdConnectUrl' => $scheme->openIdConnectUrl,
        ]);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function flow(OAuthFlow $flow): array|stdClass
    {
        return self::object([
            'authorizationUrl' => $flow->authorizationUrl,
            'tokenUrl' => $flow->tokenUrl,
            'refreshUrl' => $flow->refreshUrl,
            'scopes' => self::map($flow->scopes),
        ]);
    }

    /**
     * @return array<array-key, mixed>|stdClass
     */
    private static function requirement(SecurityRequirement $requirement): array|stdClass
    {
        return self::map($requirement->schemes);
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    private static function schema(Schema $schema): array|stdClass
    {
        $keywords = $schema->keywords;
        $written = $keywords;

        if (isset($keywords['type'])) {
            $written['type'] = count($keywords['type']) === 1 ? $keywords['type'][0] : $keywords['type'];
        }

        if (isset($keywords['items'])) {
            $written['items'] = self::schema($keywords['items']);
        }

        if (isset($keywords['properties'])) {
            $written['properties'] = self::map(array_map(self::schema(...), $keywords['properties']));
        }

        $additional = $keywords['additionalProperties'] ?? null;

        if ($additional instanceof Schema) {
            $written['additionalProperties'] = self::schema($additional);
        }

        return self::ordered([...$written, ...self::compositions($schema)]);
    }

    /**
     * @return array<string, list<array<string, mixed>|stdClass>>
     */
    private static function compositions(Schema $schema): array
    {
        $written = [];
        $compositions = [
            'allOf' => $schema->keywords['allOf'] ?? [],
            'anyOf' => $schema->keywords['anyOf'] ?? [],
            'oneOf' => $schema->keywords['oneOf'] ?? [],
        ];

        foreach ($compositions as $keyword => $schemas) {
            if ($schemas !== []) {
                $written[$keyword] = array_map(self::schema(...), $schemas);
            }
        }

        return $written;
    }

    /**
     * The keywords in the order KEYWORDS lists them; {} when there is none.
     *
     * @param array<string, mixed> $keywords
     *
     * @return array<string, mixed>|stdClass
     */
    private static function ordered(array $keywords): array|stdClass
    {
        $ordered = array_replace(array_intersect_key(array_flip(self::KEYWORDS), $keywords), $keywords);

        return $ordered === [] ? new stdClass() : $ordered;
    }

    /**
     * A map by name, which is a JSON object whatever the names are: PHP turns
     * the key "0" into an integer, and json_encode() writes a list for the keys
     * 0, 1, 2 and so on, and for none.
     *
     * @template T
     *
     * @param array<array-key, T> $map
     *
     * @return array<array-key, T>|stdClass
     */
    private static function map(array $map): array|stdClass
    {
        if (!array_is_list($map)) {
            return $map;
        }

        $object = new stdClass();

        foreach ($map as $name => $value) {
            $object->{(string) $name} = $value;
        }

        return $object;
    }

    /**
     * The fields that hold something, in the order given; {} when none does.
     *
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>|stdClass
     */
    private static function object(array $fields): array|stdClass
    {
        $present = array_filter($fields, static fn(mixed $value): bool => $value !== null);

        return $present === [] ? new stdClass() : $present;
    }
}
