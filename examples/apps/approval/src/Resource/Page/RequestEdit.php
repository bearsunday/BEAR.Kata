<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\Approval\Resource\AbstractPageForward;

use function array_filter;

class RequestEdit extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $requestId, string|null $title = null, string|null $body = null, int|null $amount = null): static
    {
        $sent = array_filter(
            ['title' => $title, 'body' => $body, 'amount' => $amount],
            static fn (string|int|null $value): bool => $value !== null,
        );

        return $this->forward($this->resource->put('app://self/request-edit', ['requestId' => $requestId] + $sent));
    }
}
