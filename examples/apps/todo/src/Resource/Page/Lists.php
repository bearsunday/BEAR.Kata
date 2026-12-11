<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

class Lists extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onGet(): static
    {
        return $this->show($this->resource->get('app://self/lists'));
    }

    public function onPost(string $listName): static
    {
        return $this->show($this->resource->post('app://self/lists', ['listName' => $listName]));
    }
}
