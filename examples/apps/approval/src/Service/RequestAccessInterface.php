<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Service\Auth\Member;

interface RequestAccessInterface
{
    /** The member's own request, or a submitted request of someone else for an approver. */
    public function viewable(Member $member, string $requestId): Request|null;

    /** The member's own request. */
    public function owned(Member $member, string $requestId): Request|null;

    /** A request an approver may decide: submitted and someone else's. */
    public function decidable(Member $member, string $requestId): Request|null;
}
