<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Entity\Member;
use BEAR\Kata\Exception\UnauthenticatedException;
use BEAR\Kata\Query\MemberQueryInterface;

final readonly class MemberGuard
{
    public function __construct(
        private MemberSessionInterface $session,
        private MemberQueryInterface $member,
    ) {
    }

    public function member(): Member
    {
        return $this->current() ?? throw new UnauthenticatedException();
    }

    public function current(): Member|null
    {
        $memberId = $this->session->memberId();

        return $memberId === null ? null : $this->member->item($memberId);
    }
}
