<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Entity;

/** One uploaded file and, once it has finished, how many of its rows went where. */
final readonly class Import
{
    public function __construct(
        public string $importId,
        public string $fileName,
        public string $uploadedAt,
        public ImportStatus $importStatus,
        public int|null $importedCount,
        public int|null $duplicateCount,
        public int|null $failedCount,
    ) {
    }

    public function isFinished(): bool
    {
        return $this->importStatus === ImportStatus::Finished;
    }
}
