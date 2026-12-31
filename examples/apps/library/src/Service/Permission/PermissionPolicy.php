<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Permission;

use MyVendor\Library\Service\Auth\LibraryUser;

final readonly class PermissionPolicy
{
    public function allows(LibraryUser $user, Permission $permission): bool
    {
        return match ($permission) {
            Permission::Anyone, Permission::Resident => true,
            Permission::Staff => $user->isStaff,
        };
    }
}
