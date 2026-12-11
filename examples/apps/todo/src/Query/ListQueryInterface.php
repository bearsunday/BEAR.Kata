<?php

declare(strict_types=1);

namespace MyVendor\Todo\Query;

use MyVendor\Todo\Entity\TodoList;
use Ray\MediaQuery\Annotation\DbQuery;

interface ListQueryInterface
{
    #[DbQuery('list_item')]
    public function item(int $listId): TodoList|null;

    #[DbQuery('list_by_name')]
    public function byName(string $listName): TodoList|null;

    /** @return list<TodoList> */
    #[DbQuery('list_list')]
    public function list(): array;
}
