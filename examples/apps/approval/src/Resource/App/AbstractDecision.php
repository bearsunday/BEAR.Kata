<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Resource\AppResource;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\DecisionRecorderInterface;

/** An approver's decision on a submitted request; the decision is also the request's new status. */
#[NoHttpCache]
abstract class AbstractDecision extends AppResource
{
    private const string INBOX = '/inbox';

    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestQueryInterface $requests,
        private readonly DecisionRecorderInterface $recorder,
    ) {
    }

    protected function decide(string $requestId, RequestStatus $to, string $submittedAt, string|null $comment): static
    {
        $member = $this->guard->member();
        $request = $this->decidableBy($member->userId, $requestId);
        if ($request === null) {
            return $this->notFound();
        }

        if ($this->recorder->record($requestId, $to->value, $submittedAt, $member->userId, $comment)) {
            return $this->seeOther(self::INBOX);
        }

        return $this->afterNoChange($member->userId, $requestId, $to, $submittedAt);
    }

    private function afterNoChange(int $approverId, string $requestId, RequestStatus $to, string $submittedAt): static
    {
        $current = $this->decidableBy($approverId, $requestId);
        if ($current === null) {
            return $this->notFound();
        }

        if ($current->submittedAt !== $submittedAt) {
            return $this->resubmitted();
        }

        return $current->status === $to ? $this->seeOther(self::INBOX) : $this->conflict($current->status, '判断できません');
    }

    /** The request, unless it is missing, a draft or the approver's own. */
    private function decidableBy(int $approverId, string $requestId): Request|null
    {
        $request = $this->requests->item($requestId);

        return $request === null || $request->applicantId === $approverId || $request->status === RequestStatus::Draft ? null : $request;
    }
}
