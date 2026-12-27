<?php

declare(strict_types=1);

namespace MyVendor\Event\Interceptor;

use MyVendor\Event\Exception\UnauthenticatedException;
use MyVendor\Event\Service\Auth\Organizer;
use MyVendor\Event\Service\Auth\UserInterface;
use Override;
use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

final readonly class OrganizerOnlyInterceptor implements MethodInterceptor
{
    public function __construct(
        private UserInterface $user,
    ) {
    }

    /**
     * @param MethodInvocation<T> $invocation
     *
     * @template T of object
     */
    #[Override]
    public function invoke(MethodInvocation $invocation): mixed
    {
        if (! $this->user instanceof Organizer) {
            throw new UnauthenticatedException();
        }

        return $invocation->proceed();
    }
}
