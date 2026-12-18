<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;

final readonly class ApproverDecision implements ApproverDecisionInterface
{
    private const string INBOX = '/inbox';

    public function __construct(
        private MemberGuard $guard,
        private RequestQueryInterface $requests,
        private DecisionRecorderInterface $recorder,
        private AppResponseInterface $response,
    ) {
    }

    public function decide(ResourceObject $ro, string $requestId, RequestStatus $to, string $submittedAt, string|null $comment): ResourceObject
    {
        $member = $this->guard->member();
        $request = $this->decidableBy($member->userId, $requestId);
        if ($request === null) {
            return $this->response->notFound($ro);
        }

        if ($this->recorder->record($requestId, $to->value, $submittedAt, $member->userId, $comment)) {
            return $this->response->seeOther($ro, self::INBOX);
        }

        return $this->afterNoChange($ro, $member->userId, $requestId, $to, $submittedAt);
    }

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    private function afterNoChange(ResourceObject $ro, int $approverId, string $requestId, RequestStatus $to, string $submittedAt): ResourceObject
    {
        $current = $this->decidableBy($approverId, $requestId);
        if ($current === null) {
            return $this->response->notFound($ro);
        }

        if ($current->submittedAt !== $submittedAt) {
            return $this->response->resubmitted($ro);
        }

        return $current->status === $to ? $this->response->seeOther($ro, self::INBOX) : $this->response->conflict($ro, $current->status, '判断できません');
    }

    /**
     * The request, unless it is missing, a draft or the approver's own.
     *
     * Wider than RequestAccess::decidable(), which takes only submitted requests:
     * a decision sent again after it was recorded must still find the request to answer 303.
     */
    private function decidableBy(int $approverId, string $requestId): Request|null
    {
        $request = $this->requests->item($requestId);

        return $request === null || $request->applicantId === $approverId || $request->status === RequestStatus::Draft ? null : $request;
    }
}
