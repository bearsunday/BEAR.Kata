<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Entity\RequestStatus;

/** An approver's decision on a submitted request; the decision is also the request's new status. */
interface ApproverDecisionInterface
{
    /**
     * Records the decision and answers 303 to the inbox; 404 or 409 when it cannot.
     *
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function decide(ResourceObject $ro, string $requestId, RequestStatus $to, string $submittedAt, string|null $comment): ResourceObject;
}
