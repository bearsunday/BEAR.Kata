<?php

declare(strict_types=1);

namespace MyVendor\Todo\Query;

use MyVendor\Todo\Entity\Todo;
use MyVendor\Todo\Factory\TodoFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface TodoQueryInterface
{
    #[DbQuery('todo_item', factory: TodoFactory::class)]
    public function item(string $todoId): Todo|null;

    /**
     * Open todos first, then by due date with no due date last.
     *
     * @param int|null $done 1 for completed todos only, 0 for open ones only
     */
    #[DbQuery('todo_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $listId, int|null $done = null, int $perPage = 20): PagesInterface;
}
