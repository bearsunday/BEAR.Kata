<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface UserCommandInterface
{
    /** Affects no row when the user is already bound. */
    #[DbQuery('user_bind')]
    public function bind(int $userId, string $provider, string $subject): AffectedRows;
}
