<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Query\RequestQueryInterface;
use MyVendor\Approval\Service\Auth\Member;
use Override;

final readonly class RequestAccess implements RequestAccessInterface
{
    public function __construct(
        private RequestQueryInterface $requests,
    ) {
    }

    #[Override]
    public function viewable(Member $member, string $requestId): Request|null
    {
        return $this->owned($member, $requestId) ?? ($member->isApprover ? $this->decidable($member, $requestId) : null);
    }

    #[Override]
    public function owned(Member $member, string $requestId): Request|null
    {
        $request = $this->requests->item($requestId);

        return $request !== null && $member->owns($request->applicantId) ? $request : null;
    }

    #[Override]
    public function decidable(Member $member, string $requestId): Request|null
    {
        $request = $this->requests->item($requestId);

        return $request !== null && $request->status === RequestStatus::Submitted && ! $member->owns($request->applicantId) ? $request : null;
    }
}
