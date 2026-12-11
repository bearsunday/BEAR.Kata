<?php

declare(strict_types=1);

namespace MyVendor\Todo\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Todo\Entity\Todo;
use MyVendor\Todo\Factory\TodoFactory;
use MyVendor\Todo\Query\ListQueryInterface;
use MyVendor\Todo\Query\TodoQueryInterface;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

class Todos extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly ListQueryInterface $list,
        private readonly TodoQueryInterface $todo,
        private readonly TodoFactory $todoFactory,
    ) {
    }

    /** @param int|null $done 1 for completed todos only, 0 for open ones only */
    #[Link(rel: 'goListIndex', href: 'app://self/lists')]
    #[Link(rel: 'goTodoList', href: 'app://self/todos{?listId}')]
    #[JsonSchema('todoList.json')]
    public function onGet(int $listId, int|null $done = null, int $page = 1): static
    {
        $list = $this->list->item($listId);
        if ($list === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'List not found', 'listId' => $listId];

            return $this;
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
}
