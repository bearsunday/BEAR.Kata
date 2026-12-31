<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use MyVendor\Library\Query\MemberQueryInterface;
use MyVendor\Library\Service\ThrottleInterface;
use Override;
use SensitiveParameter;

use function password_verify;

/** Five wrong passwords for one member, or 60 tries in all, from one address stop that address for 15 minutes. */
final readonly class SignIn implements SignInInterface
{
    private const int TRIES_PER_MEMBER = 5;
    private const int TRIES_PER_ADDRESS = 60;
    private const string INTERVAL = '15 minutes';

    /** Verified for an unknown number, so that the answer takes as long as for a known one. */
    private const string NO_MEMBER_HASH = '$2y$12$hGahLbhpN1msAk9o6LyOFOleXJVaMDkhilZOipwKxVlPhyBpG58CC';

    public function __construct(
        private MemberQueryInterface $member,
        private ThrottleInterface $throttle,
    ) {
    }

    #[Override]
    public function verify(
        int $memberId,
        #[SensitiveParameter]
        string $password,
    ): int|SignInRefusal {
        $action = 'sign-in/' . $memberId;
        if (! $this->throttle->allows('sign-in', self::TRIES_PER_ADDRESS, self::INTERVAL) || ! $this->throttle->allows($action, self::TRIES_PER_MEMBER, self::INTERVAL)) {
            return SignInRefusal::TooMany;
        }

        $member = $this->member->item($memberId);
        if (! password_verify($password, $member->passwordHash ?? self::NO_MEMBER_HASH) || $member === null) {
            return SignInRefusal::Wrong;
        }

        $this->throttle->forget($action);

        return $member->memberId;
    }
}
