<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestDiscard extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doDeleteRequest')]
    #[RequiredPermission(Permission::Member)]
    public function onDelete(string $requestId): static
    {
        if ($this->access->owned($this->guard->member(), $requestId) === null) {
            return $this->response->notFound($this);
        }

        if ($this->requestCmd->delete($requestId)->count === 0) {
            $current = $this->access->owned($this->guard->member(), $requestId);

            return $current === null ? $this->response->notFound($this) : $this->response->conflict($this, $current->status, '捨てられません');
        }

        return $this->response->seeOther($this, '/requests');
    }
}
