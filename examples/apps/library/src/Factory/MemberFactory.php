<?php

declare(strict_types=1);

namespace MyVendor\Library\Factory;

use MyVendor\Library\Entity\Member;
use SensitiveParameter;

/** The database keeps the role as 0 or 1. */
final readonly class MemberFactory
{
    public function factory(
        int $memberId,
        string $name,
        int $isStaff,
        #[SensitiveParameter]
        string $passwordHash,
    ): Member {
        return new Member($memberId, $name, $isStaff === 1, $passwordHash);
    }
}
