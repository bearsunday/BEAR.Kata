<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

/** The company's sign-in service (OAuth/OIDC). */
interface IdentityProviderInterface
{
    /** Where to send the browser to sign in; `$state` comes back to the callback unchanged. */
    public function authorizeUrl(string $state): string;

    /** The identity the one-time `$code` stands for, or null when the service does not vouch for it. */
    public function identity(string $code): Identity|null;
}
