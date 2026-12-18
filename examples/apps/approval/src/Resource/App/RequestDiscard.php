<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Resource\AppResource;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestDiscard extends AppResource
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
    ) {
    }

    #[RequiredPermission(Permission::Member)]
    public function onDelete(string $requestId): static
    {
        if ($this->access->owned($this->guard->member(), $requestId) === null) {
            return $this->notFound();
        }

        if ($this->requestCmd->delete($requestId)->count === 0) {
            $current = $this->access->owned($this->guard->member(), $requestId);

            return $current === null ? $this->notFound() : $this->conflict($current->status, '捨てられません');
        }

        return $this->seeOther('/requests');
    }
}
