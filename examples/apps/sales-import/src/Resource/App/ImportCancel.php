<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\SalesImport\Query\ImportCommandInterface;
use MyVendor\SalesImport\Query\ImportFileCommandInterface;
use MyVendor\SalesImport\Query\ImportLineCommandInterface;
use MyVendor\SalesImport\Query\ImportQueryInterface;
use MyVendor\SalesImport\Query\SaleCommandInterface;
use Ray\AuraSqlModule\Annotation\Transactional;

/** The dedicated path of doCancelImport, so a page can send it as a POST. */
class ImportCancel extends ResourceObject
{
    private const int CONFLICT = 409;

    public function __construct(
        private readonly ImportQueryInterface $import,
        private readonly ImportCommandInterface $importCmd,
        private readonly SaleCommandInterface $saleCmd,
        private readonly ImportLineCommandInterface $importLineCmd,
        private readonly ImportFileCommandInterface $importFileCmd,
    ) {
    }

    /**
     * Takes the sales of a finished import out of the months and forgets the import.
     *
     * Repeating it, or cancelling an import that is not there, ends at the list as well (ALPS: idempotent).
     */
    #[Alps('doCancelImport')]
    #[Transactional]
    #[JsonSchema(schema: 'importRef.json', params: 'import_id.json')]
    public function onDelete(string $importId): static
    {
        if ($this->importCmd->cancel($importId)->isAffected()) {
            $this->saleCmd->deleteByImport($importId);
            $this->importLineCmd->deleteByImport($importId);
            $this->importFileCmd->delete($importId);

            return $this->toList();
        }

        $import = $this->import->item($importId);
        if ($import === null) {
            return $this->toList();
        }

        $this->code = self::CONFLICT;
        $this->body = ['message' => 'Only a finished import can be cancelled', 'importStatus' => $import->importStatus->value];

        return $this;
    }

    private function toList(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/imports';
        $this->body = [];

        return $this;
    }
}
