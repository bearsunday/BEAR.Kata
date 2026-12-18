<?php

declare(strict_types=1);

namespace MyVendor\Approval\Module;

use Override;
use Ray\Aop\AbstractMatcher;
use ReflectionClass;
use ReflectionMethod;

use function str_starts_with;

/** The classes under Resource\App, so a new app resource is guarded without opting in. */
final class AppResourceMatcher extends AbstractMatcher
{
    private const string NAMESPACE = 'MyVendor\\Approval\\Resource\\App\\';

    /** @param ReflectionClass<object> $class */
    #[Override]
    public function matchesClass(ReflectionClass $class, array $arguments): bool
    {
        return str_starts_with($class->name, self::NAMESPACE);
    }

    /** Used as a method matcher, it keeps the methods an app resource declares itself. */
    #[Override]
    public function matchesMethod(ReflectionMethod $method, array $arguments): bool
    {
        return $this->matchesClass($method->getDeclaringClass(), $arguments);
    }
}
