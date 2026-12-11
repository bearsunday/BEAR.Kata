<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

class ListRename extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onPost(int $listId, string $listName): static
    {
        return $this->show($this->resource->put('app://self/list-rename', ['listId' => $listId, 'listName' => $listName]));
    }
}
