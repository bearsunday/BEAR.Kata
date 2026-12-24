<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

/** Who the provider says the person is. `$subject` never changes; `$name` may be empty. */
final readonly class SocialIdentity
{
    public function __construct(
        public SocialProvider $provider,
        public string $subject,
        public string $name,
    ) {
    }
}
