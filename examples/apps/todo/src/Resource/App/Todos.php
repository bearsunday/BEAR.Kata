<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Todo\Entity\Todo;
use MyVendor\Todo\Factory\TodoFactory;
use MyVendor\Todo\Input\TodoCreateInput;
use MyVendor\Todo\Query\ListCommandInterface;
use MyVendor\Todo\Query\ListQueryInterface;
use MyVendor\Todo\Query\TodoCommandInterface;
use MyVendor\Todo\Query\TodoQueryInterface;
use MyVendor\Todo\Service\IdGeneratorInterface;
use Ray\AuraSqlModule\Pagerfanta\Page;
use Ray\InputQuery\Attribute\Input;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

class Todos extends ResourceObject
{
    private const int PER_PAGE = 20;
    private const int CONFLICT = 409;

    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly ListCommandInterface $listCmd,
        private readonly TodoQueryInterface $todo,
        private readonly TodoCommandInterface $todoCmd,
        private readonly TodoFactory $todoFactory,
        private readonly IdGeneratorInterface $idGenerator,
    ) {
    }

    /** @param int|null $done 1 for completed todos only, 0 for open ones only */
    #[Link(rel: 'goListIndex', href: 'app://self/lists')]
    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[Link(rel: 'goTodo', href: 'app://self/todo{?todoId}')]
    #[Link(rel: 'doCreateTodo', href: 'app://self/todos{?listId}', method: 'post')]
    #[Link(rel: 'doCompleteTodo', href: 'app://self/todo-complete{?todoId}', method: 'put')]
    #[Link(rel: 'doReopenTodo', href: 'app://self/todo-reopen{?todoId}', method: 'put')]
    #[Link(rel: 'doClearCompleted', href: 'app://self/todo-clear{?listId}', method: 'delete')]
    #[Link(rel: 'doRenameList', href: 'app://self/todos{?listId}', method: 'put')]
    #[Link(rel: 'doDeleteList', href: 'app://self/todos{?listId}', method: 'delete')]
    #[JsonSchema('todoList.json')]
    public function onGet(int $listId, int|null $done = null, int $page = 1): static
    {
        $list = $this->list->item($listId);
        if ($list === null) {
            return $this->listNotFound($listId);
        }

        $pages = $this->todo->list($listId, $done, self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $todoPage = $pages[$page];
        assert($todoPage instanceof Page);
        /** @var list<array<string, mixed>> $rows */
        $rows = $todoPage->data;

        $this->body = [
            'listId' => $list->listId,
            'listName' => $list->listName,
            'page' => $page,
            'lastPage' => $lastPage,
            'todos' => array_map(static fn (Todo $todo): array => [
                'todoId' => $todo->todoId,
                'title' => $todo->title,
                'dueDate' => $todo->dueDate,
                'priority' => $todo->priority->value,
                'done' => $todo->done,
            ], $this->todoFactory->fromRows($rows)),
        ];

        return $this;
    }

    #[JsonSchema(schema: 'todoRef.json', params: 'todo_create.json')]
    public function onPost(#[Input]
    TodoCreateInput $input,): static
    {
        if ($this->list->item($input->listId) === null) {
            return $this->listNotFound($input->listId);
        }

        $todoId = $this->idGenerator->next();
        $this->todoCmd->add($todoId, $input->listId, $input->title, $input->note, $input->dueDate, $input->priority);

        $this->code = Code::CREATED;
        $this->headers['Location'] = '/todo?todoId=' . $todoId;
        $this->body = ['todoId' => $todoId, 'listId' => $input->listId];

        return $this;
    }

    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[JsonSchema(schema: 'list.json', params: 'list_update.json')]
    public function onPut(int $listId, string $listName): static
    {
        if ($this->list->item($listId) === null) {
            return $this->listNotFound($listId);
        }

        $sameName = $this->list->byName($listName);
        if ($sameName !== null && $sameName->listId !== $listId) {
            $this->code = self::CONFLICT;
            $this->body = ['message' => 'List name is already used', 'listName' => $listName];

            return $this;
        }

        $this->listCmd->update($listId, $listName);
        $this->body = ['listId' => $listId, 'listName' => $listName];

        return $this;
    }

    #[Link(rel: 'goListIndex', href: 'app://self/lists')]
    public function onDelete(int $listId): static
    {
        if ($this->list->item($listId) === null) {
            return $this->listNotFound($listId);
        }

        $this->listCmd->delete($listId);
        $this->code = Code::NO_CONTENT;
        $this->body = [];

        return $this;
    }

    private function listNotFound(int $listId): static
    {
        $this->code = Code::NOT_FOUND;
        $this->body = ['message' => 'List not found', 'listId' => $listId];

        return $this;
    }
}
