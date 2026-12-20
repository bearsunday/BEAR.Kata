<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Query;

use MyVendor\SalesImport\Entity\Import;
use MyVendor\SalesImport\Factory\ImportFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface ImportQueryInterface
{
    #[DbQuery('import_item', factory: ImportFactory::class)]
    public function item(string $importId): Import|null;

    /** Latest upload first; the counts are null until an import finishes. */
    #[DbQuery('import_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $perPage = 20): PagesInterface;

    /**
     * The ids of the imports still to run, oldest upload first: running ones (stopped halfway) and waiting ones.
     *
     * @return list<array{id: string}>
     */
    #[DbQuery('import_list_pending')]
    public function listPending(): array;
}
