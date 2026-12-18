<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use MyVendor\SalesImport\Entity\ImportFile;
use MyVendor\SalesImport\Factory\ImportFileFactory;
use Ray\MediaQuery\Annotation\DbQuery;

interface ImportFileQueryInterface
{
    #[DbQuery('import_file_item', factory: ImportFileFactory::class)]
    public function item(string $importId): ImportFile|null;
}
