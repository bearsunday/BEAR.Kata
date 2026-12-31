<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use MyVendor\Library\Exception\UnauthenticatedException;

final readonly class UserGuard
{
    public function __construct(
        private UserInterface $user,
    ) {
    }

    public function user(): LibraryUser
    {
        if (! $this->user instanceof LibraryUser) {
            throw new UnauthenticatedException();
        }

        return $this->user;
    }
}
