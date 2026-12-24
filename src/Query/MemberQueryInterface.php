<?php

declare(strict_types=1);

namespace BEAR\Kata\Query;

use BEAR\Kata\Entity\Member;
use Ray\MediaQuery\Annotation\DbQuery;

interface MemberQueryInterface
{
    #[DbQuery('member_item')]
    public function item(string $id): Member|null;

    #[DbQuery('member_by_identity')]
    public function byIdentity(string $provider, string $subject): Member|null;
}
