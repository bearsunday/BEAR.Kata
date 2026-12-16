<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

interface DecisionRecorderInterface
{
    /**
     * Moves a submitted request to the decided state and records the decision in one transaction.
     *
     * @return bool false when the request was not in the submitted state of that submission
     */
    public function record(string $requestId, string $decision, string $submittedAt, int $approverId, string|null $comment): bool;
}
