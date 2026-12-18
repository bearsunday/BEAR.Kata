<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

use MyVendor\Approval\Exception\UnauthenticatedException;

final readonly class MemberGuard
{
    public function __construct(
        private UserInterface $user,
    ) {
    }

    public function member(): Member
    {
        if (! $this->user instanceof Member) {
            throw new UnauthenticatedException();
        }

        return $this->user;
    }
}
