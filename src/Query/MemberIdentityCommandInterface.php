<?php

declare(strict_types=1);

namespace BEAR\Kata\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface MemberIdentityCommandInterface
{
    #[DbQuery('member_identity_add')]
    public function add(string $provider, string $subject, string $memberId): void;
}
