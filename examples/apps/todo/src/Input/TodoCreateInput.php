<?php

declare(strict_types=1);

namespace MyVendor\Todo\Input;

use Ray\InputQuery\Attribute\Input;

final readonly class TodoCreateInput
{
    public string|null $note;
    public string|null $dueDate;

    /** An empty note or dueDate, which an HTML form sends for a blank field, means none. */
    public function __construct(
        #[Input]
        public int $listId,
        #[Input]
        public string $title,
        #[Input]
        string|null $note = null,
        #[Input]
        string|null $dueDate = null,
        #[Input]
        public string $priority = 'normal',
    ) {
        $this->note = $note === '' ? null : $note;
        $this->dueDate = $dueDate === '' ? null : $dueDate;
    }
}
