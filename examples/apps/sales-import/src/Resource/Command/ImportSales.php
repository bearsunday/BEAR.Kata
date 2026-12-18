<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Command;

use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Service\Import\SalesImporter;
use Ray\AuraSqlModule\Annotation\Transactional;

/** One import in one transaction: its sales go into the months together, or not at all. */
class ImportSales extends ResourceObject
{
    public function __construct(
        private readonly SalesImporter $importer,
    ) {
    }

    #[Transactional]
    public function onPost(string $importId): static
    {
        $this->importer->import($importId);
        $this->body = ['importId' => $importId];

        return $this;
    }
}
