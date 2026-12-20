<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use MyVendor\SalesImport\Factory\ImportLineFactory;
use MyVendor\SalesImport\Result\ImportOutcome;
use Ray\MediaQuery\Annotation\DbQuery;

interface ImportLineQueryInterface
{
    /** Every row of the import in file order: imported ones from the sales, the others from the import lines. */
    #[DbQuery('import_line_list', factory: ImportLineFactory::class)]
    public function list(string $importId): ImportOutcome;
}
