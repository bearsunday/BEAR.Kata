<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Resource\AppResource;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestWithdraw extends AppResource
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
    ) {
    }

    #[RequiredPermission(Permission::Member)]
    public function onPut(string $requestId): static
    {
        if ($this->access->owned($this->guard->member(), $requestId) === null) {
            return $this->notFound();
        }

        if ($this->requestCmd->withdraw($requestId)->count === 0) {
            return $this->afterNoChange($requestId);
        }

        return $this->seeOther($this->requestLocation($requestId));
    }

    private function afterNoChange(string $requestId): static
    {
        $current = $this->access->owned($this->guard->member(), $requestId);
        if ($current === null) {
            return $this->notFound();
        }

        return $current->status === RequestStatus::Withdrawn
            ? $this->seeOther($this->requestLocation($requestId))
            : $this->conflict($current->status, '取り下げられません');
    }
}
