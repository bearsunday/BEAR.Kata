<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Todo\Query\TodoQueryInterface;

class Todo extends ResourceObject
{
    public function __construct(
        private readonly TodoQueryInterface $todo,
    ) {
    }

    #[JsonSchema('todo.json')]
    public function onGet(string $todoId): static
    {
        $todo = $this->todo->item($todoId);
        if ($todo === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Todo not found', 'todoId' => $todoId];

            return $this;
        }

        $this->body = [
            'todoId' => $todo->todoId,
            'listId' => $todo->listId,
            'title' => $todo->title,
            'note' => $todo->note,
            'dueDate' => $todo->dueDate,
            'priority' => $todo->priority->value,
            'done' => $todo->done,
            'completedAt' => $todo->completedAt,
        ];

        return $this;
    }
}
