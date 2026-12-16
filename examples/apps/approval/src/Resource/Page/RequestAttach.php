<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use MyVendor\Approval\Resource\AbstractPageForward;
use MyVendor\Approval\Resource\App\RequestAttach as AppRequestAttach;
use Ray\InputQuery\Attribute\InputFile;

class RequestAttach extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        string $requestId,
        #[InputFile(
            maxSize: AppRequestAttach::MAX_BYTES,
            allowedTypes: AppRequestAttach::ALLOWED_TYPES,
            allowedExtensions: AppRequestAttach::ALLOWED_EXTENSIONS,
        )]
        FileUpload|ErrorFileUpload $attachment,
    ): static {
        return $this->forward($this->resource->post('app://self/request-attach', ['requestId' => $requestId, 'attachment' => $attachment]));
    }
}
