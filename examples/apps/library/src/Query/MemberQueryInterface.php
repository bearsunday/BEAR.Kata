<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Entity\Member;
use MyVendor\Library\Factory\MemberFactory;
use Ray\MediaQuery\Annotation\DbQuery;

interface MemberQueryInterface
{
    #[DbQuery('member_item', factory: MemberFactory::class)]
    public function item(int $memberId): Member|null;
}
