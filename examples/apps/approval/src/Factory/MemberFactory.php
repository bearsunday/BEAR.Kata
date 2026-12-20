<?php

declare(strict_types=1);

namespace MyVendor\Approval\Factory;

use MyVendor\Approval\Service\Auth\Member;

final readonly class MemberFactory
{
    /** @param int $isApprover SQLite stores the flag as 0 or 1. */
    public function factory(int $id, string $name, int $isApprover): Member
    {
        return new Member($id, $name, $isApprover === 1);
    }
}
