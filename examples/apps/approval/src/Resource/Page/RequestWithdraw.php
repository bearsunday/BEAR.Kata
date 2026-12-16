<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\Approval\Resource\AbstractPageForward;

class RequestWithdraw extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $requestId): static
    {
        return $this->forward($this->resource->put('app://self/request-withdraw', ['requestId' => $requestId]));
    }
}
