<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Factory;

use MyVendor\SalesImport\Entity\ImportLine;

final readonly class ImportLineFactory
{
    public function factory(int $rowNumber, string $outcome, string|null $rowText, string|null $failReason): ImportLine
    {
        return new ImportLine($rowNumber, $outcome, $rowText, $failReason);
    }
}
