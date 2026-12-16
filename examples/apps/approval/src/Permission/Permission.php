<?php

declare(strict_types=1);

namespace MyVendor\Approval\Permission;

enum Permission
{
    case Member;
    case Approver;
}
