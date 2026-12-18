<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Command;

use BEAR\AppMeta\AbstractAppMeta;
use BEAR\Defer\Attribute\Defer;
use BEAR\Defer\DeferInterface;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Method;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Exception\RunImportsLockException;
use MyVendor\SalesImport\Query\ImportCommandInterface;
use MyVendor\SalesImport\Query\ImportLineQueryInterface;
use MyVendor\SalesImport\Query\ImportQueryInterface;

use function fclose;
use function flock;
use function fopen;
use function is_dir;
use function mkdir;

use const LOCK_EX;
use const LOCK_NB;
use const LOCK_UN;

/**
 * Runs the imports that wait, oldest upload first. cron starts it every 5 minutes: `php bin/command.php post /run-imports`.
 *
 * The file of an import was saved when it was uploaded, so nothing is lost when a run stops halfway: the import stays
 * running and the next run does it again. Only what may be lost is deferred until after the response: the notice of
 * each finished import, and deleting the files of finished imports.
 */
class RunImports extends ResourceObject
{
    public function __construct(
        private readonly ImportQueryInterface $import,
        private readonly ImportCommandInterface $importCmd,
        private readonly ImportLineQueryInterface $importLine,
        private readonly ResourceInterface $resource,
        private readonly DeferInterface $defer,
        private readonly AbstractAppMeta $appMeta,
    ) {
    }

    #[Defer(['doPurgeImportFiles'])]
    #[Link(rel: 'doPurgeImportFiles', href: 'command://self/purge-import-files', method: 'post')]
    public function onPost(): static
    {
        if (! is_dir($this->appMeta->tmpDir)) {
            mkdir($this->appMeta->tmpDir, 0777, true);
        }

        $lockFile = $this->appMeta->tmpDir . '/run-imports.lock';
        $lock = fopen($lockFile, 'c');
        if ($lock === false) {
            throw new RunImportsLockException($lockFile);
        }

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            // The previous run is still going; an import it did not list waits for the next run.
            $this->body = ['imports' => []];

            return $this;
        }

        try {
            $this->body = ['imports' => $this->runPending()];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $this;
    }

    /** @return list<array{importId: string, importedCount: int, duplicateCount: int, failedCount: int}> */
    private function runPending(): array
    {
        $finished = [];
        foreach ($this->import->listPending() as ['id' => $importId]) {
            $this->importCmd->start($importId);
            $this->resource->post('command://self/import-sales', ['importId' => $importId]);
            $outcome = $this->importLine->list($importId);
            $finished[] = [
                'importId' => $importId,
                'importedCount' => $outcome->importedCount(),
                'duplicateCount' => $outcome->duplicateCount(),
                'failedCount' => $outcome->failedCount(),
            ];
            // Only an import that finished in this run is told about; a run with nothing to do sends nothing.
            $this->defer->add($this->resource->newRequest(Method::POST, 'command://self/send-import-notice', ['importId' => $importId]));
        }

        return $finished;
    }
}
