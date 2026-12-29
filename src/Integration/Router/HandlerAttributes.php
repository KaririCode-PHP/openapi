<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Integration\Router;

use Closure;
use KaririCode\OpenApi\Attribute\Operation;
use KaririCode\OpenApi\Attribute\Parameter;
use KaririCode\OpenApi\Attribute\RequestBody;
use KaririCode\OpenApi\Attribute\Response;
use KaririCode\OpenApi\Attribute\Tag;
use KaririCode\OpenApi\Attribute\Undocumented;
use ReflectionClass;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;

/**
 * The OpenAPI attributes of a route handler, read once per route: on a
 * controller method, given as [Controller::class, 'method'] or
 * 'Controller::method'; on the __invoke() of an invokable class, given by
 * its name; or on a closure, one made from a method, $controller->show(...),
 * included. The class of a method adds its #[Tag]s and may be
 * #[Undocumented] as a whole.
 *
 * Preconditions: a handler that names no loaded class or no method of it
 * cannot be read, so it counts as #[Undocumented]: RouteDescriber leaves
 * its route out rather than publish one that may be internal (ADR-008).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; reflection loads the handler's class through the
 * autoloader.
 *
 * Example:
 *
 *     $attributes = HandlerAttributes::of([BookController::class, 'show']);
 *     $attributes->responses;   // the #[Response] attributes of show(), in order
 *
 * References: PHP attributes (Reflection*::getAttributes()); ADR-003;
 * ADR-008.
 *
 * @see https://www.php.net/manual/en/language.attributes.reflection.php
 *
 * @internal
 */
final readonly class HandlerAttributes
{
    /**
     * @param list<Response> $responses
     * @param list<Parameter> $parameters
     * @param list<string> $tags
     */
    private function __construct(
        public bool $undocumented = false,
        public ?Operation $operation = null,
        public ?RequestBody $requestBody = null,
        public array $responses = [],
        public array $parameters = [],
        public array $tags = [],
    ) {}

    /**
     * @param string|array{0: string, 1: string}|Closure $handler
     */
    public static function of(string|array|Closure $handler): self
    {
        [$function, $class] = self::reflect($handler);

        if ($function === null) {
            // Its #[Undocumented] cannot be read either, so it is assumed.
            return new self(undocumented: true);
        }

        $operations = self::instances($function, Operation::class);
        $bodies = self::instances($function, RequestBody::class);

        return new self(
            undocumented: self::instances($function, Undocumented::class) !== [] || ($class !== null && $class->getAttributes(Undocumented::class) !== []),
            operation: $operations[0] ?? null,
            requestBody: $bodies[0] ?? null,
            responses: self::instances($function, Response::class),
            parameters: self::instances($function, Parameter::class),
            tags: $class === null ? [] : array_map(static fn(Tag $tag): string => $tag->name, self::classInstances($class, Tag::class)),
        );
    }

    /**
     * @param string|array{0: string, 1: string}|Closure $handler
     *
     * @return array{ReflectionFunctionAbstract|null, ReflectionClass<object>|null}
     */
    private static function reflect(string|array|Closure $handler): array
    {
        if ($handler instanceof Closure) {
            $function = new ReflectionFunction($handler);

            // A closure made from a method answers for the method's class; an anonymous one belongs to none.
            return [$function, $function->isAnonymous() ? null : $function->getClosureCalledClass()];
        }

        [$class, $method] = is_array($handler) ? $handler : self::split($handler);

        if (!class_exists($class) || !method_exists($class, $method)) {
            return [null, null];
        }

        return [new ReflectionMethod($class, $method), new ReflectionClass($class)];
    }

    /**
     * @return array{string, string} 'Controller::method' or an invokable class's name, as class and method
     */
    private static function split(string $handler): array
    {
        $parts = explode('::', $handler, 2);

        return [$parts[0], $parts[1] ?? '__invoke'];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $attribute
     *
     * @return list<T>
     */
    private static function instances(ReflectionFunctionAbstract $function, string $attribute): array
    {
        $instances = [];

        foreach ($function->getAttributes($attribute) as $reflection) {
            $instances[] = $reflection->newInstance();
        }

        return $instances;
    }

    /**
     * @template T of object
     *
     * @param ReflectionClass<object> $class
     * @param class-string<T> $attribute
     *
     * @return list<T>
     */
    private static function classInstances(ReflectionClass $class, string $attribute): array
    {
        $instances = [];

        foreach ($class->getAttributes($attribute) as $reflection) {
            $instances[] = $reflection->newInstance();
        }

        return $instances;
    }
}
