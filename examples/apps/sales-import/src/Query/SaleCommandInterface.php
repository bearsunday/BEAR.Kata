<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface SaleCommandInterface
{
    /** Affects no row when the same line (sale date, receipt number, line number) is already there. */
    #[DbQuery('sale_add')]
    public function add(
        string $saleDate,
        string $receiptNumber,
        string $receiptLineNumber,
        string $productName,
        int $quantity,
        int $amount,
        string $importId,
        int $rowNumber,
    ): AffectedRows;

    #[DbQuery('sale_delete_by_import')]
    public function deleteByImport(string $importId): void;
}
