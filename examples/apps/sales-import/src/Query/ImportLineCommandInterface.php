<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface ImportLineCommandInterface
{
    /** A row that did not go into the sales: no reason for a duplicate, a reason for a failed row. */
    #[DbQuery('import_line_add')]
    public function add(string $importId, int $rowNumber, string|null $rowText, string|null $failReason): void;

    #[DbQuery('import_line_delete_by_import')]
    public function deleteByImport(string $importId): void;
}
