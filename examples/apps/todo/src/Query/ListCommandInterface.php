<?php

declare(strict_types=1);

namespace MyVendor\Todo\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface ListCommandInterface
{
    #[DbQuery('list_add')]
    public function add(string $listName): void;

    #[DbQuery('list_update')]
    public function update(int $listId, string $listName): void;

    /** Deletes the todos of the list too. */
    #[DbQuery('list_delete')]
    public function delete(int $listId): void;
}
