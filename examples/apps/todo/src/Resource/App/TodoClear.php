<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Todo\Query\ListQueryInterface;
use MyVendor\Todo\Query\TodoCommandInterface;

class TodoClear extends ResourceObject
{
    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly TodoCommandInterface $todoCmd,
    ) {
    }

    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    public function onDelete(int $listId): static
    {
        if ($this->list->item($listId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'List not found', 'listId' => $listId];

            return $this;
        }

        $this->todoCmd->clear($listId);
        $this->code = Code::NO_CONTENT;
        $this->body = [];

        return $this;
    }
}
