<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Entity\Decision;
use Ray\MediaQuery\Annotation\DbQuery;

interface DecisionQueryInterface
{
    #[DbQuery('decision_last')]
    public function last(string $requestId): Decision|null;

    /** @return list<Decision> Oldest first */
    #[DbQuery('decision_list')]
    public function list(string $requestId): array;
}
