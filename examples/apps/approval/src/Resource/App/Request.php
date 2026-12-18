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
use MyVendor\Approval\Query\DecisionQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

use function array_map;

#[Alps('Request')]
#[NoHttpCache]
class Request extends ResourceObject
{
    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly AttachmentQueryInterface $attachments,
        private readonly DecisionQueryInterface $decisions,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goRequest')]
    #[RequiredPermission(Permission::Member)]
    #[Link(rel: 'goAttachment', href: 'app://self/attachment{?attachmentId}')]
    #[Link(rel: 'doUpdateRequest', href: 'app://self/request-edit{?requestId}', method: 'put')]
    #[Link(rel: 'doAttachFile', href: 'app://self/request-attach{?requestId}', method: 'post')]
    #[Link(rel: 'doSubmitRequest', href: 'app://self/request-submit{?requestId}', method: 'put')]
    #[Link(rel: 'doWithdrawRequest', href: 'app://self/request-withdraw{?requestId}', method: 'put')]
    #[Link(rel: 'doDeleteRequest', href: 'app://self/request-discard{?requestId}', method: 'delete')]
    #[Link(rel: 'goHistory', href: 'app://self/request-history{?requestId}')]
    #[Link(rel: 'goMyRequestList', href: 'app://self/requests')]
    #[JsonSchema(schema: 'request.json')]
    public function onGet(string $requestId): static
    {
        $request = $this->access->viewable($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->response->notFound($this);
        }

        $this->body = [
            'requestId' => $request->requestId,
            'title' => $request->title,
            'body' => $request->body,
            'amount' => $request->amount,
            'status' => $request->status->value,
            'applicantName' => $request->applicantName,
            'submittedAt' => $request->submittedAt,
            'comment' => $this->decisions->last($requestId)?->comment,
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
