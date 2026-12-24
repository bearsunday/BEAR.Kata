<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

/** `$linkTo` is the member who adds the provider, or null for a login. */
final readonly class LoginAttempt
{
    public function __construct(
        public SocialProvider $provider,
        public string|null $linkTo,
    ) {
    }
}
