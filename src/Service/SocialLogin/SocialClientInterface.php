<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Exception\SocialLoginFailedException;

interface SocialClientInterface
{
    /** Where to send the browser; the provider returns `$state` to the callback unchanged. */
    public function authorizationUrl(string $state, string $codeVerifier): string;

    /**
     * The person the one-time `$code` stands for. `$codeVerifier` is the one the authorization URL was made with.
     *
     * @throws SocialLoginFailedException
     */
    public function identity(string $code, string $codeVerifier): SocialIdentity;
}
