<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\InvalidMediaTypeException;

/**
 * The schema of a body in one media type. A request body or a response
 * maps media types such as application/json to one of these.
 *
 * Preconditions: none on the schema; a body with no schema says only that
 * the media type is sent. check() is the rule for the media type names
 * that RequestBody and Response use as keys.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\MediaType;
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 *
 * $response = new Response('The book', ['application/json' => new MediaType(Schema::ref('Book'))]);
 *
 * assert($response->content['application/json']->schema?->references() === ['Book']);
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Media Type Object; RFC 6838 §4.2
 * (media type names); ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#media-type-object
 *
 * @api
 */
final readonly class MediaType
{
    private const string NAME = '[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]*';

    public function __construct(
        public ?Schema $schema = null,
    ) {}

    /**
     * Checks the keys of a content map: type/subtype, a "*" for either
     * part, and parameters after ";".
     *
     * @param array<array-key, MediaType> $content
     *
     * @throws DocumentException when a key is not a media type
     */
    public static function check(array $content): void
    {
        foreach (array_keys($content) as $name) {
            if (preg_match('~\A(?:\*|' . self::NAME . ')/(?:\*|' . self::NAME . ')(?:\s*;[^\r\n]*)?\z~', (string) $name) !== 1) {
                throw InvalidMediaTypeException::named((string) $name);
            }
        }
    }
}
