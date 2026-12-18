<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

use MyVendor\Approval\Query\UserCommandInterface;
use MyVendor\Approval\Query\UserQueryInterface;

/** Finds the registered user an identity stands for; the first sign-in binds the identity to the user with that email. */
final readonly class MemberDirectory
{
    public function __construct(
        private UserQueryInterface $users,
        private UserCommandInterface $userCmd,
    ) {
    }

    public function signIn(Identity $identity): Member|null
    {
        $member = $this->users->bySubject($identity->provider, $identity->subject);
        if ($member !== null) {
            return $member;
        }

        $member = $this->users->byEmail($identity->email);
        if ($member === null) {
            return null;
        }

        return $this->userCmd->bind($member->userId, $identity->provider, $identity->subject)->count === 1 ? $member : null;
    }
}
