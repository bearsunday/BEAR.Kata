<?php

declare(strict_types=1);

namespace MyVendor\Todo\Query;

use DateTimeInterface;
use Ray\MediaQuery\Annotation\DbQuery;

interface TodoCommandInterface
{
    #[DbQuery('todo_add')]
    public function add(
        string $todoId,
        int $listId,
        string $title,
        string|null $note,
        string|null $dueDate,
        string $priority,
    ): void;

    #[DbQuery('todo_update')]
    public function update(
        string $todoId,
        string $title,
        string|null $note,
        string|null $dueDate,
        string $priority,
    ): void;

    /** Affects no row when the todo is already completed. */
    #[DbQuery('todo_complete')]
    public function complete(string $todoId, DateTimeInterface $completedAt): void;

    /** Affects no row when the todo is open. */
    #[DbQuery('todo_reopen')]
    public function reopen(string $todoId): void;

    #[DbQuery('todo_delete')]
    public function delete(string $todoId): void;

    /** Deletes the completed todos of the list. */
    #[DbQuery('todo_clear')]
    public function clear(int $listId): void;
}
