<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Factory;

use MyVendor\SalesImport\Entity\ImportFile;

final readonly class ImportFileFactory
{
    public function factory(string $importId, string $salesFile): ImportFile
    {
        return new ImportFile($importId, $salesFile);
    }
}
