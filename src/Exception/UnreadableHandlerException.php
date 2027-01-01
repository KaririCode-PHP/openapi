<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationFailure;

// ── Exception: UnreadableHandlerException ────────────────────────
// A route whose handler cannot be read (code 3830).
// ─────────────────────────────────────────────────────────────────────

/**
 * A route whose handler names no loaded class, or no method of it: a
 * mistyped name, an interface, a function or a service id. Its
 * #[Undocumented] cannot be read either, so RouteDescriber can neither
 * describe the route nor leave it out without saying so.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-007): a kariricode/contract Configuration failure, code OA_3830
 * (OaCode::UnreadableHandler). Its private constructor fixes the code; each named
 * constructor states one rule. It implements DocumentException, so a catch
 * of that name takes it with the other failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value it was given (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\OpenApi\Core\Model\Info;
 * use KaririCode\OpenApi\Document;
 * use KaririCode\OpenApi\Exception\UnreadableHandlerException;
 * use KaririCode\OpenApi\Integration\Router\RouteDescriber;
 * use KaririCode\Router\Core\RouteRegistry;
 *
 * $router = new RouteRegistry();
 * $router->post('/cache/flush', 'cache.flush');   // a service id
 *
 * try {
 *     new RouteDescriber()->describe($router, new Document(new Info('Bookstore API', '1.0.0')));
 * } catch (UnreadableHandlerException $refused) {
 *     assert($refused->pattern === '/cache/flush');
 * }
 * assert(isset($refused));
 * ```
 *
 * References: kariricode/router, RouteEntry (what a handler may be);
 * KaririCode Specification 4.8.1 §8.4; ADR-006, ADR-007, ADR-008.
 *
 * @see https://github.com/KaririCode-PHP/router
 *
 * @api
 */
final class UnreadableHandlerException extends ConfigurationFailure implements DocumentException
{
    /** The pattern of the route. */
    public private(set) string $pattern = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: OaCode::UnreadableHandler, message: $message);
    }

    public static function ofRoute(string $pattern): self
    {
        $failure = new self('The handler of route ' . self::quote($pattern) . ' names no class that can be loaded, or no method of it.');
        $failure->pattern = $pattern;

        return $failure;
    }
}
