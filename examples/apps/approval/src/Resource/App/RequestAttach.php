<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use MyVendor\Approval\Attribute\RequiredPermission;
use MyVendor\Approval\Query\AttachmentCommandInterface;
use MyVendor\Approval\Query\AttachmentQueryInterface;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\IdGeneratorInterface;
use MyVendor\Approval\Service\Permission\Permission;
use MyVendor\Approval\Service\RequestAccessInterface;
use Ray\InputQuery\Attribute\InputFile;

use function count;
use function file_get_contents;

#[NoHttpCache]
class RequestAttach extends ResourceObject
{
    public const int MAX_BYTES = 10_485_760;
    private const int MAX_FILES = 5;
    private const int CONFLICT = 409;
    public const array ALLOWED_TYPES = ['application/pdf', 'image/png', 'image/jpeg'];
    public const array ALLOWED_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg'];
    private const string TOO_MANY = 'この稟議には、資料をこれ以上添えられません（5 つまでです）';
    private const string REJECTED_FILE = '資料は 10MB までの PDF か画像（PNG・JPEG）を選んでください';

    public function __construct(
        private readonly MemberGuard $guard,
        private readonly RequestAccessInterface $access,
        private readonly AttachmentQueryInterface $attachments,
        private readonly AttachmentCommandInterface $attachmentCmd,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doAttachFile')]
    #[RequiredPermission(Permission::Member)]
    public function onPost(
        string $requestId,
        #[InputFile(
            maxSize: self::MAX_BYTES,
            allowedTypes: self::ALLOWED_TYPES,
            allowedExtensions: self::ALLOWED_EXTENSIONS,
        )]
        FileUpload|ErrorFileUpload $attachment,
    ): static {
        $request = $this->access->owned($this->guard->member(), $requestId);
        if ($request === null) {
            return $this->response->notFound($this);
        }

        if (! $request->status->isEditable()) {
            return $this->response->conflict($this, $request->status, '添えられません');
        }

        if (count($this->attachments->list($requestId)) >= self::MAX_FILES) {
            $this->code = self::CONFLICT;
            $this->body = ['message' => self::TOO_MANY];

            return $this;
        }

        if ($attachment instanceof ErrorFileUpload) {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => self::REJECTED_FILE];

            return $this;
        }

        $this->attachmentCmd->add(
            $this->idGenerator->next(),
            $requestId,
            $attachment->name,
            $attachment->type,
            $attachment->size,
            (string) file_get_contents($attachment->tmpName),
        );

        return $this->response->seeOther($this, $this->response->requestLocation($requestId));
    }
}
