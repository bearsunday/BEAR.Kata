<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\FileUpload\ErrorFileUpload;
use Koriym\FileUpload\FileUpload;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\SalesImport\Service\Import\SalesFile;
use Ray\InputQuery\Attribute\InputFile;

class Imports extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/imports{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }

    /** Accepted: 303 to the result of the new import. Refused: the reason, for the sentence of stories.md. */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        #[InputFile(maxSize: SalesFile::MAX_BYTES, allowedExtensions: SalesFile::EXTENSIONS)]
        FileUpload|ErrorFileUpload $salesFile,
    ): static {
        $app = $this->resource->post('app://self/imports', ['salesFile' => $salesFile]);
        if ($app->code === Code::CREATED) {
            $this->code = Code::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = $app->headers['Location'];
            $this->body = [];

            return $this;
        }

        $this->code = $app->code;
        $this->body = $app->body;

        return $this;
    }
}
