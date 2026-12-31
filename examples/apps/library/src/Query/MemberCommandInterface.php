<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface MemberCommandInterface
{
    /** Changes nothing, but makes other transactions on the member wait. */
    #[DbQuery('member_lock')]
    public function lock(int $memberId): void;
}
