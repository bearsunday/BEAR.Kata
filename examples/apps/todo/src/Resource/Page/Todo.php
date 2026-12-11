<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\Page;

use BEAR\Resource\ResourceInterface;

use function array_filter;

class Todo extends AbstractPage
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    public function onGet(string $todoId): static
    {
        return $this->show($this->resource->get('app://self/todo', ['todoId' => $todoId]));
    }

    public function onPost(
        string $todoId,
        string|null $title = null,
        string|null $note = null,
        string|null $dueDate = null,
        string|null $priority = null,
    ): static {
        $sent = array_filter(
            ['title' => $title, 'note' => $note, 'dueDate' => $dueDate, 'priority' => $priority],
            static fn (string|null $value): bool => $value !== null,
        );

        return $this->show($this->resource->put('app://self/todo', ['todoId' => $todoId] + $sent));
    }
}
