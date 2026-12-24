<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

#[Alps('ApproveConfirm')]
#[NoHttpCache]
class ApproveConfirm extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** `submittedAt` is the one `review` showed; a request submitted again since gives 409. */
    #[Alps('goApproveConfirm')]
    #[RequiredPermission(Permission::Approver)]
    #[Link(rel: 'doApproveRequest', href: 'app://self/request-approve{?requestId,submittedAt}', method: 'put')]
    #[Link(rel: 'goReview', href: 'app://self/review{?requestId}')]
    #[JsonSchema(schema: 'approveConfirm.json')]
    public function onGet(string $requestId, string $submittedAt): static
    {
        $request = $this->access->decidable($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->response->notFound($this);
        }

        if ($request->submittedAt !== $submittedAt) {
            return $this->response->resubmitted($this);
        }

        $this->body = [
            'requestId' => $request->requestId,
            'title' => $request->title,
            'amount' => $request->amount,
            'applicantName' => $request->applicantName,
            'submittedAt' => $request->submittedAt,
        ];

        return $this;
    }
}
