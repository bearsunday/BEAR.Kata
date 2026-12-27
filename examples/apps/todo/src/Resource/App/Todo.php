<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Todo\Input\TodoUpdateInput;
use MyVendor\Todo\Query\TodoCommandInterface;
use MyVendor\Todo\Query\TodoQueryInterface;
use Ray\InputQuery\Attribute\Input;

#[Alps('Todo')]
#[Cacheable(expiry: 'never')]
class Todo extends ResourceObject
{
    public function __construct(
        private readonly TodoQueryInterface $todo,
        private readonly TodoCommandInterface $todoCmd,
    ) {
    }

    #[Alps('goTodo')]
    #[DependsOn(uri: 'app://self/todo?todoId={todoId}')]
    #[DependsOn(uri: 'app://self/todos?listId={listId}')]
    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[Link(rel: 'doUpdateTodo', href: 'app://self/todo{?todoId}', method: 'put')]
    #[Link(rel: 'doCompleteTodo', href: 'app://self/todo-complete{?todoId}', method: 'put')]
    #[Link(rel: 'doReopenTodo', href: 'app://self/todo-reopen{?todoId}', method: 'put')]
    #[Link(rel: 'doDeleteTodo', href: 'app://self/todo{?todoId}', method: 'delete')]
    #[JsonSchema('todo.json')]
    public function onGet(string $todoId): static
    {
        $todo = $this->todo->item($todoId);
        if ($todo === null) {
            return $this->notFound($todoId);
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

    #[Alps('doUpdateTodo')]
    #[JsonSchema(schema: 'todoRef.json', params: 'todo_update.json')]
    public function onPut(#[Input]
    TodoUpdateInput $input,): static
    {
        $todo = $this->todo->item($input->todoId);
        if ($todo === null) {
            return $this->notFound($input->todoId);
        }

        $this->todoCmd->update(
            $todo->todoId,
            $input->title ?? $todo->title,
            $this->removable($input->note, $todo->note),
            $this->removable($input->dueDate, $todo->dueDate),
            $input->priority ?? $todo->priority->value,
        );

        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/todo?todoId=' . $todo->todoId;
        $this->body = [];

        return $this;
    }

    #[Alps('doDeleteTodo')]
    public function onDelete(string $todoId): static
    {
        $todo = $this->todo->item($todoId);
        if ($todo === null) {
            return $this->notFound($todoId);
        }

        $this->todoCmd->delete($todoId);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/todos?listId=' . $todo->listId;
        $this->body = [];

        return $this;
    }

    /** The value to store for a field that an empty string removes. */
    private function removable(string|null $sent, string|null $current): string|null
    {
        if ($sent === null) {
            return $current;
        }

        return $sent === '' ? null : $sent;
    }

    private function notFound(string $todoId): static
    {
        $this->code = Code::NOT_FOUND;
        $this->body = ['message' => 'Todo not found', 'todoId' => $todoId];

        return $this;
    }
}
