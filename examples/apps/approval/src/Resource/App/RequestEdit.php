<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestEdit extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A null argument keeps the value. */
    #[Alps('doUpdateRequest')]
    #[RequiredPermission(Permission::Member)]
    #[JsonSchema(params: 'request_update.json')]
    public function onPut(string $requestId, string|null $title = null, string|null $body = null, int|null $amount = null): static
    {
        $request = $this->access->owned($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->response->notFound($this);
        }

        if (! $request->status->isEditable()) {
            return $this->response->conflict($this, $request->status, '直せません');
        }

        $this->requestCmd->update($requestId, $title, $body, $amount);

        return $this->response->seeOther($this, $this->response->requestLocation($requestId));
    }
}
