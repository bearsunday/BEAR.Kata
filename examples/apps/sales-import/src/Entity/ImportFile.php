<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Entity;

/** The text of an uploaded file, kept until its import finishes. */
final readonly class ImportFile
{
    public function __construct(
        public string $importId,
        public string $salesFile,
    ) {
    }
}
