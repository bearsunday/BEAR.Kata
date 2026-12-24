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
class RequestReject extends ResourceObject
{
    public function __construct(
        private readonly ApproverDecisionInterface $decision,
    ) {
    }

    #[Alps('doRejectRequest')]
    #[RequiredPermission(Permission::Approver)]
    #[JsonSchema(params: 'request_reject.json')]
    public function onPut(string $requestId, string $submittedAt, string $comment): static
    {
        return $this->decision->decide($this, $requestId, RequestStatus::Rejected, $submittedAt, $comment);
    }
}
