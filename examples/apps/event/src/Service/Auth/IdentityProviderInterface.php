<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

interface IdentityProviderInterface
{
    public function authorizeUrl(string $state): string;

    /** Null when the service refuses the code. */
    public function identity(string $code): Identity|null;
}
