<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

/** The form of doCancelImport posts here; the app cancels with DELETE on the same path. */
class ImportCancel extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $importId): static
    {
        $app = $this->resource->delete('app://self/import-cancel', ['importId' => $importId]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers['Location'];
        }

        return $this;
    }
}
