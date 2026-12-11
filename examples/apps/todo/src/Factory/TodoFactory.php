<?php

declare(strict_types=1);

namespace MyVendor\Todo\Factory;

use MyVendor\Todo\Entity\Todo;
use MyVendor\Todo\Entity\TodoPriority;

use function array_map;
use function str_contains;
use function str_replace;

final readonly class TodoFactory
{
    public function factory(
        string $id,
        int $listId,
        string $title,
        string|null $note,
        string|null $dueDate,
        string $priority,
        string|null $completedAt,
    ): Todo {
        return new Todo(
            $id,
            $listId,
            $title,
            $note,
            $dueDate,
            TodoPriority::from($priority),
            $completedAt !== null,
            $this->rfc3339($completedAt),
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Todo>
     */
    public function fromRows(array $rows): array
    {
        return array_map(fn (array $row): Todo => $this->factory(
            (string) $row['id'],
            (int) $row['list_id'],
            (string) $row['title'],
            $row['note'],
            $row['due_date'],
            (string) $row['priority'],
            $row['completed_at'],
        ), $rows);
    }

    /** A database DATETIME (`2026-01-15 09:00:00`, stored in UTC) as RFC 3339. */
    private function rfc3339(string|null $dateTime): string|null
    {
        if ($dateTime === null || str_contains($dateTime, 'T')) {
            return $dateTime;
        }

        return str_replace(' ', 'T', $dateTime) . 'Z';
    }
}
