<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\PickedIdentityProvider;
use Override;
use Ray\Di\AbstractModule;

/** Development context: prefix the app context with `dev-` (`dev-html-app`) to sign in without a password. */
final class DevModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(IdentityProviderInterface::class)->to(PickedIdentityProvider::class);
    }
}
