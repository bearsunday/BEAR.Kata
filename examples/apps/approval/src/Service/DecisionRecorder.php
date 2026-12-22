<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use DateTimeInterface;
use MyVendor\Approval\Query\DecisionCommandInterface;
use MyVendor\Approval\Query\RequestCommandInterface;
use Override;
use Ray\AuraSqlModule\Annotation\Transactional;

class DecisionRecorder implements DecisionRecorderInterface
{
    public function __construct(
        private readonly RequestCommandInterface $requestCmd,
        private readonly DecisionCommandInterface $decisionCmd,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly DateTimeInterface $now,
    ) {
    }

    #[Override]
    #[Transactional]
    public function record(string $requestId, string $decision, string $submittedAt, int $approverId, string|null $comment): bool
    {
        if ($this->requestCmd->decide($requestId, $decision, $submittedAt, $approverId)->count === 0) {
            return false;
        }

        $this->decisionCmd->add($this->idGenerator->next(), $requestId, $approverId, $decision, $comment, new Timestamp($this->now));

        return true;
    }
}
