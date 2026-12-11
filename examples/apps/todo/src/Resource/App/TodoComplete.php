<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Todo\Query\TodoCommandInterface;
use MyVendor\Todo\Query\TodoQueryInterface;
use MyVendor\Todo\Service\ClockInterface;

class TodoComplete extends ResourceObject
{
    public function __construct(
        private readonly TodoQueryInterface $todo,
        private readonly TodoCommandInterface $todoCmd,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Link(rel: 'goTodo', href: 'app://self/todo{?todoId}')]
    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[JsonSchema('todoRef.json')]
    public function onPut(string $todoId): static
    {
        $todo = $this->todo->item($todoId);
        if ($todo === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Todo not found', 'todoId' => $todoId];

            return $this;
        }

        $this->todoCmd->complete($todoId, $this->clock->now());
        $this->body = ['todoId' => $todo->todoId, 'listId' => $todo->listId];

        return $this;
    }
}
