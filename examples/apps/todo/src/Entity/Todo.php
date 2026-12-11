<?php

declare(strict_types=1);

namespace MyVendor\Todo\Entity;

final readonly class Todo
{
    public function __construct(
        public string $todoId,
        public int $listId,
        public string $title,
        public string|null $note,
        public string|null $dueDate,
        public TodoPriority $priority,
        public bool $done,
        public string|null $completedAt,
    ) {
    }
}
