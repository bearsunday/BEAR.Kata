<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Service\Permission\Permission;

class RequestReturn extends AbstractDecision
{
    #[RequiredPermission(Permission::Approver)]
    #[JsonSchema(params: 'request_return.json')]
    public function onPut(string $requestId, string $submittedAt, string $comment): static
    {
        return $this->decide($requestId, RequestStatus::Returned, $submittedAt, $comment);
    }
}
