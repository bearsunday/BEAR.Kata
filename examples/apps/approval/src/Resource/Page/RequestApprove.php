<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\Approval\Resource\AbstractPageForward;

class RequestApprove extends AbstractPageForward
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

        return $this->forward($this->resource->put('app://self/request-approve', $comment === '' ? $sent : $sent + ['comment' => $comment]));
    }
}
