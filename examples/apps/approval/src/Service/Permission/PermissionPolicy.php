<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Permission;

use MyVendor\Approval\Service\Auth\Member;

final readonly class PermissionPolicy
{
    public function allows(Member $member, Permission $permission): bool
    {
        return match ($permission) {
            Permission::Member => true,
            Permission::Approver => $member->isApprover,
        };
    }
}
