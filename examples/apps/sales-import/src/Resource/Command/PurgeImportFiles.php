<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Command;

use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Query\ImportFileCommandInterface;

/** Deletes the files of finished imports. Deferred after each run; a file missed now goes with the next run. */
class PurgeImportFiles extends ResourceObject
{
    public function __construct(
        private readonly ImportFileCommandInterface $importFileCmd,
    ) {
    }

    public function onPost(): static
    {
        $this->importFileCmd->purgeFinished();
        $this->body = [];

        return $this;
    }
}
