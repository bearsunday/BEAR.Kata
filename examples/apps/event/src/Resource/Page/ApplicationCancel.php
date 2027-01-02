<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

class ApplicationCancel extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $applicationToken): static
    {
        return $this->response->relay($this, $this->resource->delete('app://self/application-cancel', ['applicationToken' => $applicationToken]));
    }
}
