<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use function bin2hex;
use function random_bytes;

/** `$linkTo` is the member who adds the provider, or null for a login. */
final readonly class LoginAttempt
{
    /** @param string $codeVerifier the PKCE secret; only its hash goes through the browser */
    public function __construct(
        public SocialProvider $provider,
        public string|null $linkTo,
        public string $codeVerifier,
    ) {
    }

    public static function start(SocialProvider $provider, string|null $linkTo): self
    {
        return new self($provider, $linkTo, bin2hex(random_bytes(32)));
    }
}
