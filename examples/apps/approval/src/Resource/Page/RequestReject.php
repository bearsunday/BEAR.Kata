<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\Approval\Resource\AbstractPageForward;

class RequestReject extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $requestId, string $submittedAt, string $comment = ''): static
    {
        return $this->forward($this->resource->put('app://self/request-reject', ['requestId' => $requestId, 'submittedAt' => $submittedAt, 'comment' => $comment]));
    }
}
