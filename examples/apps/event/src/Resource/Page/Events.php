<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

class Events extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
    ) {
    }

    public function onGet(): static
    {
        return $this->response->relay($this, $this->resource->get('app://self/events'));
    }
}
