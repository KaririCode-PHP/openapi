<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Core\Model;

use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\EmptyTextException;

/**
 * The one rule the objects of the model share for their texts: a field
 * that is present holds at least one character. An empty title, name or
 * description is a mistake in the code that builds the document, and
 * OpenAPI tools show it as a blank.
 *
 * Preconditions: $object and $field name the OpenAPI object and field, so
 * the message points at the call that broke the rule.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Text::required($title, 'Info', 'title');            // throws on ''
 *     Text::optional($summary, 'Info', 'summary');        // null passes
 *
 * References: OpenAPI Specification 3.1.2 (the REQUIRED fields of each
 * object); ADR-001.
 *
 * @see https://spec.openapis.org/oas/v3.1.2.html#info-object
 *
 * @internal
 */
final readonly class Text
{
    /**
     * @throws DocumentException when $value is empty
     */
    public static function required(string $value, string $object, string $field): void
    {
        if ($value === '') {
            throw EmptyTextException::in($object, $field);
        }
    }

    /**
     * @throws DocumentException when $value is given and empty
     */
    public static function optional(?string $value, string $object, string $field): void
    {
        if ($value === '') {
            throw EmptyTextException::in($object, $field);
        }
    }
}
