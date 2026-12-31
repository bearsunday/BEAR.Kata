<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

/** The sign-in service (OAuth). */
interface IdentityProviderInterface
{
    /** Where to send the browser to sign in; `$state` comes back to the callback unchanged. */
    public function authorizeUrl(string $state): string;

    /** The identity the one-time `$code` stands for, or null when the service refuses the code. */
    public function identity(string $code): Identity|null;
}
