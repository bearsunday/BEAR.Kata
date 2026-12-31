<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Entity\Loan;
use MyVendor\Library\Entity\OverdueLoan;
use Ray\MediaQuery\Annotation\DbQuery;

interface LoanQueryInterface
{
    #[DbQuery('loan_item')]
    public function item(string $loanId): Loan|null;

    /** The open loan of the book. There is at most one. */
    #[DbQuery('loan_by_book')]
    public function byBook(int $bookId): Loan|null;

    /** @return array<Loan> The open loans of the member, nearest due date first */
    #[DbQuery('loan_list_by_member')]
    public function listByMember(int $memberId): array;

    /** @return array<OverdueLoan> Longest overdue first */
    #[DbQuery('loan_list_overdue')]
    public function listOverdue(string $today): array;
}
