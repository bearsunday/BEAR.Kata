<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\Auth;

/**
 * `$emailTrusted` is true only when the provider vouches that the address belongs to this user now.
 *
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final readonly class AuthenticatedUser
{
    public string $subject;

    public function __construct(
        public string $id,
        public string $email,
        public string $name,
        public string $provider = 'google',
        string|null $subject = null,
        public bool $emailTrusted = false,
    ) {
        $this->subject = $subject ?? $id;
    }
}
