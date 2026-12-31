<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Entity\Member;
use MyVendor\Library\Factory\MemberFactory;
use MyVendor\Library\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface TokenQueryInterface
{
    /** The member an unexpired token was issued to. */
    #[DbQuery('token_by_token_hash', factory: MemberFactory::class)]
    public function byTokenHash(string $tokenHash, Timestamp $now): Member|null;
}
