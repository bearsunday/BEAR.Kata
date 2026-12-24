<?php

declare(strict_types=1);

namespace BEAR\Kata\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface MemberCommandInterface
{
    #[DbQuery('member_add')]
    public function add(string $id, string $name): void;
}
