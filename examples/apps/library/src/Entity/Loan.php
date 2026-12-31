<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

/** Dates are those of Japan, `Y-m-d`. */
final readonly class Loan
{
    public function __construct(
        public string $loanId,
        public int $bookId,
        public string $title,
        public string $author,
        public int $memberId,
        public string $memberName,
        public string $lentOn,
        public string $dueOn,
        public string|null $returnedOn,
    ) {
    }

    /** The due date itself is not overdue. */
    public function isOverdue(string $today): bool
    {
        return $this->returnedOn === null && $this->dueOn < $today;
    }
}
