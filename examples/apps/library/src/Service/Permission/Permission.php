<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Permission;

enum Permission
{
    /** Without signing in */
    case Anyone;
    case Resident;
    case Staff;
}
