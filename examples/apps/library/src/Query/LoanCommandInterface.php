<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface LoanCommandInterface
{
    #[DbQuery('loan_add')]
    public function add(string $loanId, int $bookId, int $memberId, string $lentOn, string $dueOn): void;

    /** Only an open loan. */
    #[DbQuery('loan_return')]
    public function return(string $loanId, string $returnedOn): AffectedRows;
}
