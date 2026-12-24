<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use BEAR\Streamer\StreamTransferInject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\AttachmentQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;

use function assert;
use function fopen;
use function fwrite;
use function rawurlencode;
use function rewind;
use function strlen;

#[Alps('attachment')]
#[NoHttpCache]
class Attachment extends ResourceObject
{
    use StreamTransferInject;

    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly AttachmentQueryInterface $attachments,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** The body is the file's bytes. */
    #[Alps('goAttachment')]
    #[RequiredPermission(Permission::Member)]
    public function onGet(string $attachmentId): static
    {
        $file = $this->attachments->item($attachmentId);
        if ($file === null || $this->access->viewable($this->guard->member(), $file->requestId) === null) {
            return $this->response->notFound($this);
        }

        $stream = fopen('php://temp', 'r+b');
        assert($stream !== false);
        fwrite($stream, $file->content);
        rewind($stream);
        $this->headers[ResponseHeader::CONTENT_TYPE] = $file->mediaType;
        $this->headers[ResponseHeader::CONTENT_LENGTH] = (string) strlen($file->content);
        $this->headers[ResponseHeader::CONTENT_DISPOSITION] = "attachment; filename*=UTF-8''" . rawurlencode($file->fileName);
        $this->body = $stream;

        return $this;
    }
}
