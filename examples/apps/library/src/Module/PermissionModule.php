<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use MyVendor\Library\Interceptor\RequiredPermissionInterceptor;
use MyVendor\Library\Service\Permission\PermissionPolicy;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** Puts RequiredPermission in front of every `on*` method of the app resources. */
final class PermissionModule extends AbstractModule
{
    /** By namespace, so a new app resource is guarded without opting in. */
    private const string APP_RESOURCES = 'MyVendor\\Library\\Resource\\App\\';

    #[Override]
    protected function configure(): void
    {
        $this->bind(PermissionPolicy::class)->in(Scope::SINGLETON);
        $this->bindInterceptor(
            $this->matcher->startsWith(self::APP_RESOURCES),
            $this->matcher->startsWith('on'),
            [RequiredPermissionInterceptor::class],
        );
    }
}
