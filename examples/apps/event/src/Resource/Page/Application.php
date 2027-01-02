<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\PageResponseInterface;

#[NoHttpCache]
class Application extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly PageResponseInterface $response,
    ) {
    }

    public function onGet(string $applicationToken): static
    {
        return $this->response->relay($this, $this->resource->get('app://self/application', ['applicationToken' => $applicationToken]));
    }
}
