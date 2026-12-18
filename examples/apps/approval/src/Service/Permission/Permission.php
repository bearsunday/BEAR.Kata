<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Permission;

enum Permission
{
    case Member;
    case Approver;
}
