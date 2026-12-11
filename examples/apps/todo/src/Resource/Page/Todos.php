<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

class Todos extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /** @param int|null $done 1 for completed todos only, 0 for open ones only */
    public function onGet(int $listId, int|null $done = null, int $page = 1): static
    {
        $this->show($this->resource->get('app://self/todos', ['listId' => $listId, 'done' => $done, 'page' => $page]));
        $this->body['doneFilter'] = $done;

        return $this;
    }

    public function onPost(int $listId, string $title, string $note = '', string $dueDate = '', string $priority = 'normal'): static
    {
        return $this->show($this->resource->post('app://self/todos', [
            'listId' => $listId,
            'title' => $title,
            'note' => $note,
            'dueDate' => $dueDate,
            'priority' => $priority,
        ]));
    }
}
