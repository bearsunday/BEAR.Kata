<?php

declare(strict_types=1);

namespace MyVendor\Approval\Auth;

/** Who the sign-in service says the person is. */
final readonly class Identity
{
    public function __construct(
        public string $provider,
        public string $subject,
        public string $email,
    ) {
    }
}
