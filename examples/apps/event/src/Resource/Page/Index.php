<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

class Index extends ResourceObject
{
    public function __construct(
        private readonly PageResponseInterface $response,
    ) {
    }

    public function onGet(): static
    {
        return $this->response->seeOther($this, '/events');
    }
}
