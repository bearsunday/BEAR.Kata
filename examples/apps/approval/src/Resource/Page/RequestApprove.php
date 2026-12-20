<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

class RequestApprove extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /** An empty comment box sends no comment. */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $requestId, string $submittedAt, string $comment = ''): static
    {
        $sent = ['requestId' => $requestId, 'submittedAt' => $submittedAt];
        $app = $this->resource->put('app://self/request-approve', $comment === '' ? $sent : $sent + ['comment' => $comment]);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
