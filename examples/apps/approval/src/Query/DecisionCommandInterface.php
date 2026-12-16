<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface DecisionCommandInterface
{
    #[DbQuery('decision_add')]
    public function add(string $decisionId, string $requestId, int $approverId, string $decision, string|null $comment, Timestamp $decidedAt): void;
}
