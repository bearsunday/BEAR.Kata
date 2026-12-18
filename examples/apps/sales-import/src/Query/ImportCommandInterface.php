<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use DateTimeInterface;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface ImportCommandInterface
{
    /** A new import starts waiting. */
    #[DbQuery('import_add')]
    public function add(string $importId, string $fileName, DateTimeInterface $uploadedAt): void;

    /** Waiting or running to running. */
    #[DbQuery('import_start')]
    public function start(string $importId): void;

    /** Running to finished. */
    #[DbQuery('import_finish')]
    public function finish(string $importId): void;

    /** Deletes the import only when it has finished. */
    #[DbQuery('import_cancel')]
    public function cancel(string $importId): AffectedRows;
}
