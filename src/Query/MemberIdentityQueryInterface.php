<?php

declare(strict_types=1);

namespace BEAR\Kata\Query;

use BEAR\Kata\Entity\MemberIdentity;
use Ray\MediaQuery\Annotation\DbQuery;

interface MemberIdentityQueryInterface
{
    /** @return list<MemberIdentity> */
    #[DbQuery('member_identity_list_by_member')]
    public function listByMember(string $memberId): array;
}
