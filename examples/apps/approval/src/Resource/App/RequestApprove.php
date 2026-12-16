<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Permission\Permission;
use MyVendor\Approval\Permission\RequiredPermission;

class RequestApprove extends AbstractDecision
{
    #[RequiredPermission(Permission::Approver)]
    #[JsonSchema(params: 'request_approve.json')]
    public function onPut(string $requestId, string $submittedAt, string|null $comment = null): static
    {
        return $this->decide($requestId, RequestStatus::Approved, $submittedAt, $comment);
    }
}
