<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

final readonly class Identity
{
    /** @param bool $emailTrusted Whether the service vouches that the email is the person's */
    public function __construct(
        public string $provider,
        public string $subject,
        public string $email,
        public bool $emailTrusted,
    ) {
    }
}
