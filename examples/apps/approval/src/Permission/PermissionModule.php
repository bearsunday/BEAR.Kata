<?php

declare(strict_types=1);

namespace MyVendor\Approval\Permission;

use MyVendor\Approval\Resource\AppResource;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** Puts RequiredPermission in front of every `on*` method of the app resources. */
final class PermissionModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(PermissionPolicy::class)->in(Scope::SINGLETON);
        $this->bindInterceptor(
            $this->matcher->subclassesOf(AppResource::class),
            $this->matcher->startsWith('on'),
            [RequiredPermissionInterceptor::class],
        );
    }
}
