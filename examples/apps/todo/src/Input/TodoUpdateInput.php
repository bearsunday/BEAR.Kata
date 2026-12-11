<?php

declare(strict_types=1);

namespace MyVendor\Todo\Input;

use Ray\InputQuery\Attribute\Input;

/** A null field was not sent and keeps its value; an empty note or dueDate removes it. */
final readonly class TodoUpdateInput
{
    public function __construct(
        #[Input]
        public string $todoId,
        #[Input]
        public string|null $title = null,
        #[Input]
        public string|null $note = null,
        #[Input]
        public string|null $dueDate = null,
        #[Input]
        public string|null $priority = null,
    ) {
    }
}
