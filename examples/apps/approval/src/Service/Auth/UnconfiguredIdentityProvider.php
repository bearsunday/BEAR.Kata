<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

use MyVendor\Approval\Exception\SignInNotConfiguredException;
use Override;

/** Bound until a sign-in service is chosen; see README "Sign-in". */
final class UnconfiguredIdentityProvider implements IdentityProviderInterface
{
    #[Override]
    public function authorizeUrl(string $state): string
    {
        throw new SignInNotConfiguredException();
    }

    #[Override]
    public function identity(string $code): Identity|null
    {
        throw new SignInNotConfiguredException();
    }
}
