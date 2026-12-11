<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

class TodoClear extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onPost(int $listId): static
    {
        return $this->show($this->resource->delete('app://self/todo-clear', ['listId' => $listId]));
    }
}
