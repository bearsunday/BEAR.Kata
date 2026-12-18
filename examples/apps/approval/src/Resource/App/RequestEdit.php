<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\RequestCommandInterface;
use MyVendor\Approval\Resource\AppResource;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[NoHttpCache]
class RequestEdit extends AppResource
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly RequestCommandInterface $requestCmd,
    ) {
    }

    /** A null argument keeps the value. */
    #[RequiredPermission(Permission::Member)]
    #[JsonSchema(params: 'request_update.json')]
    public function onPut(string $requestId, string|null $title = null, string|null $body = null, int|null $amount = null): static
    {
        $request = $this->access->owned($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->notFound();
        }

        if (! $request->status->isEditable()) {
            return $this->conflict($request->status, '直せません');
        }

        $this->requestCmd->update($requestId, $title, $body, $amount);

        return $this->seeOther($this->requestLocation($requestId));
    }
}
