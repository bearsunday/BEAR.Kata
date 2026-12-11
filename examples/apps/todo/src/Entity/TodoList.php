<?php

declare(strict_types=1);

namespace MyVendor\Todo\Entity;

final readonly class TodoList
{
    public function __construct(
        public int $listId,
        public string $listName,
        public int $openCount,
    ) {
    }
}
