<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Service\ApproverDecisionInterface;
use MyVendor\Approval\Service\Permission\Permission;

#[NoHttpCache]
class RequestApprove extends ResourceObject
{
    public function __construct(
        private readonly ApproverDecisionInterface $decision,
    ) {
    }

    #[Alps('doApproveRequest')]
    #[RequiredPermission(Permission::Approver)]
    #[JsonSchema(params: 'request_approve.json')]
    public function onPut(string $requestId, string $submittedAt, string|null $comment = null): static
    {
        return $this->decision->decide($this, $requestId, RequestStatus::Approved, $submittedAt, $comment);
    }
}
