<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

class TodoComplete extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onPost(string $todoId): static
    {
        return $this->show($this->resource->put('app://self/todo-complete', ['todoId' => $todoId]));
    }
}
