<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\DuplicateParameterException;
use KaririCode\OpenApi\Exception\InvalidStatusCodeException;

/**
 * What one method on one path does: its id, summary and description, the
 * tags that group it, the parameters it reads, the body it accepts, the
 * responses it gives by status code, whether it is deprecated, and the
 * security it asks for.
 *
 * Preconditions: a text that is given is not empty; parameters are unique
 * by location and name (OA_3824); each response key is a status code from
 * 100 to 599, a range from 1XX to 5XX, or "default" (OA_3803). PHP turns
 * the key "200" into the integer 200, so both forms are the same key.
 * $security null takes the document's requirements; an empty list makes
 * the operation public. The operationId is unique in the document, which
 * Document checks.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Core\Model\Operation;
 * use KaririCode\OpenApi\Core\Model\Parameter;
 * use KaririCode\OpenApi\Core\Model\Response;
 * use KaririCode\OpenApi\Core\Model\Schema;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Enum\OperationMethod;
 *
 * $show = new Operation(
 *     operationId: 'books.show',
 *     summary: 'One book',
 *     parameters: [Parameter::path('id', Schema::integer())],
 *     responses: [200 => new Response('The book'), 404 => new Response('No such book')],
 * );
 * $document = new Document(new Info('Bookstore API', '1.0.0'))
 *     ->withOperation('/books/{id}', OperationMethod::Get, $show);
 *
 * assert($document->paths['/books/{id}']->operations['get']->operationId === 'books.show');
 * ```
 *
 * References: OpenAPI Specification 3.1.2, Operation Object and Responses
 * Object; ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#operation-object
 *
 * @api
 */
final readonly class Operation
{
    /**
     * @param list<string> $tags
     * @param list<Parameter> $parameters
     * @param array<int|string, Response> $responses status code, range (2XX) or default => response
     * @param list<SecurityRequirement>|null $security null inherits the document's; [] makes the operation public
     *
     * @throws DocumentException when a given text or a tag is empty, two parameters clash, or a response key is not a status code
     */
    public function __construct(
        public ?string $operationId = null,
        public ?string $summary = null,
        public ?string $description = null,
        public array $tags = [],
        public array $parameters = [],
        public ?RequestBody $requestBody = null,
        public array $responses = [],
        public bool $deprecated = false,
        public ?array $security = null,
    ) {
        Text::optional(value: $operationId, object: 'Operation', field: 'operationId');
        Text::optional(value: $summary, object: 'Operation', field: 'summary');
        Text::optional(value: $description, object: 'Operation', field: 'description');

        foreach ($tags as $tag) {
            Text::required(value: $tag, object: 'Operation', field: 'tag');
        }

        self::checkParameters($parameters);

        foreach (array_keys($responses) as $status) {
            self::checkStatus($status);
        }
    }

    /**
     * @param list<Parameter> $parameters
     *
     * @throws DocumentException when two parameters share a location and a name
     */
    private static function checkParameters(array $parameters): void
    {
        $counts = array_count_values(array_map(static fn(Parameter $parameter): string => $parameter->key(), $parameters));
        foreach ($parameters as $parameter) {
            if ($counts[$parameter->key()] > 1) {
                throw DuplicateParameterException::named($parameter->name, $parameter->in);
            }
        }
    }

    /**
     * @throws DocumentException when $status is neither a status code, a range nor default
     */
    private static function checkStatus(int|string $status): void
    {
        $valid = is_int($status)
            ? $status >= 100 && $status <= 599
            : $status === 'default' || preg_match('/\A[1-5]XX\z/', $status) === 1;

        if (!$valid) {
            throw InvalidStatusCodeException::forKey((string) $status);
        }
    }
}
