<?php

declare(strict_types=1);

namespace MyVendor\Approval\Attribute;

use Attribute;
use MyVendor\Approval\Service\Permission\Permission;

/** Who may call the method. Every `on*` method of an app resource needs one: a method without it is refused. */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RequiredPermission
{
    public function __construct(
        public Permission $permission,
    ) {
    }
}
