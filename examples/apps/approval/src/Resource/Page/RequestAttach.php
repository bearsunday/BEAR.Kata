<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Resource\App\RequestAttach as AppRequestAttach;
use Ray\InputQuery\Attribute\InputFile;

class RequestAttach extends ResourceObject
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
        $app = $this->resource->post('app://self/request-attach', ['requestId' => $requestId, 'attachment' => $attachment]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
