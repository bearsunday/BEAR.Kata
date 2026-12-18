<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface ImportFileCommandInterface
{
    #[DbQuery('import_file_add')]
    public function add(string $importId, string $salesFile): void;

    #[DbQuery('import_file_delete')]
    public function delete(string $importId): void;

    /** Deletes the files of every finished import. */
    #[DbQuery('import_file_purge_finished')]
    public function purgeFinished(): void;
}
