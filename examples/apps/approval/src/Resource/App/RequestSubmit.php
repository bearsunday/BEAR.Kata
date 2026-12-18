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
use MyVendor\Approval\Service\ClockInterface;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;
use MyVendor\Approval\Service\Timestamp;

#[NoHttpCache]
class RequestSubmit extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
        private readonly ClockInterface $clock,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A repeated submit changes nothing and answers 303. */
    #[Alps('doSubmitRequest')]
    #[RequiredPermission(Permission::Member)]
    public function onPut(string $requestId): static
    {
        if ($this->access->owned($this->guard->member(), $requestId) === null) {
            return $this->response->notFound($this);
        }

        if ($this->requestCmd->submit($requestId, new Timestamp($this->clock->now()))->count === 0) {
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

        return $current->status === RequestStatus::Submitted
            ? $this->response->seeOther($this, $this->response->requestLocation($requestId))
            : $this->response->conflict($this, $current->status, '提出できません');
    }
}
