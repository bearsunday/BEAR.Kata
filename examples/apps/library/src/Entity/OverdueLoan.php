<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

/** An overdue loan with what staff need to contact the borrower. */
final readonly class OverdueLoan
{
    public function __construct(
        public string $loanId,
        public int $bookId,
        public string $title,
        public int $memberId,
        public string $memberName,
        public string $phone,
        public string $dueOn,
    ) {
    }
}
