<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\RequestStatus;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestWithdraw extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doWithdrawRequest')]
    #[RequiredPermission(Permission::Member)]
    public function onPut(string $requestId): static
    {
        if ($this->access->owned($this->guard->member(), $requestId) === null) {
            return $this->response->notFound($this);
        }

        if ($this->requestCmd->withdraw($requestId)->count === 0) {
            return $this->afterNoChange($requestId);
        }

        return $this->response->seeOther($this, $this->response->requestLocation($requestId));
    }

    private function afterNoChange(string $requestId): static
    {
        $current = $this->access->owned($this->guard->member(), $requestId);
        if ($current === null) {
            return $this->response->notFound($this);
        }

        return $current->status === RequestStatus::Withdrawn
            ? $this->response->seeOther($this, $this->response->requestLocation($requestId))
            : $this->response->conflict($this, $current->status, '取り下げられません');
    }
}
