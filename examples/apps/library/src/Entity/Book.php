<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

/** One copy, with its open loan and the number of people waiting for it. */
final readonly class Book
{
    public function __construct(
        public int $bookId,
        public string $title,
        public string $author,
        public int $waitingCount,
        public string|null $loanId,
        public string|null $dueOn,
    ) {
    }

    public function availability(): Availability
    {
        return Availability::of($this->loanId !== null, $this->waitingCount);
    }

    /** @param string $today A date in Japan, `Y-m-d` */
    public function isOverdue(string $today): bool
    {
        return $this->dueOn !== null && $this->dueOn < $today;
    }
}
