<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Entity\Attachment;
use MyVendor\Approval\Query\AttachmentQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

use function array_map;

#[Alps('Review')]
#[NoHttpCache]
class Review extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly AttachmentQueryInterface $attachments,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goReview')]
    #[RequiredPermission(Permission::Approver)]
    #[Link(rel: 'goAttachment', href: 'app://self/attachment{?attachmentId}')]
    #[Link(rel: 'goApproveConfirm', href: 'app://self/approve-confirm{?requestId,submittedAt}')]
    #[Link(rel: 'doRejectRequest', href: 'app://self/request-reject{?requestId,submittedAt}', method: 'put')]
    #[Link(rel: 'doReturnRequest', href: 'app://self/request-return{?requestId,submittedAt}', method: 'put')]
    #[Link(rel: 'goHistory', href: 'app://self/request-history{?requestId}')]
    #[Link(rel: 'goApprovalInbox', href: 'app://self/inbox')]
    #[JsonSchema(schema: 'review.json')]
    public function onGet(string $requestId): static
    {
        $request = $this->access->decidable($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->response->notFound($this);
        }

        $this->body = [
            'requestId' => $request->requestId,
            'title' => $request->title,
            'body' => $request->body,
            'amount' => $request->amount,
            'applicantName' => $request->applicantName,
            'submittedAt' => $request->submittedAt,
            'attachments' => array_map(static fn (Attachment $file): array => [
                'attachmentId' => $file->attachmentId,
                'fileName' => $file->fileName,
                'mediaType' => $file->mediaType,
                'size' => $file->size,
            ], $this->attachments->list($requestId)),
        ];

        return $this;
    }
}
