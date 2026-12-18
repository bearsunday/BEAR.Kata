<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Entity\ImportLine;
use MyVendor\SalesImport\Entity\ImportStatus;
use MyVendor\SalesImport\Query\ImportLineQueryInterface;
use MyVendor\SalesImport\Query\ImportQueryInterface;

use function array_map;

#[Alps('Import')]
class Import extends ResourceObject
{
    public function __construct(
        private readonly ImportQueryInterface $import,
        private readonly ImportLineQueryInterface $importLine,
    ) {
    }

    #[Alps('goImport')]
    #[Link(rel: 'doCancelImport', href: 'app://self/import-cancel{?importId}', method: 'delete')]
    #[Link(rel: 'goImportList', href: 'app://self/imports')]
    #[JsonSchema(schema: 'import.json', params: 'import_id.json')]
    public function onGet(string $importId): static
    {
        $import = $this->import->item($importId);
        if ($import === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Import not found', 'importId' => $importId];

            return $this;
        }

        $failed = $import->importStatus === ImportStatus::Finished ? $this->importLine->list($importId)->failed() : [];
        $this->body = [
            'importId' => $import->importId,
            'fileName' => $import->fileName,
            'uploadedAt' => $import->uploadedAt,
            'importStatus' => $import->importStatus->value,
            'importedCount' => $import->importedCount,
            'duplicateCount' => $import->duplicateCount,
            'failedCount' => $import->failedCount,
            'failedRows' => array_map(static fn (ImportLine $line): array => [
                'rowNumber' => $line->rowNumber,
                'rowText' => $line->rowText,
                'failReason' => $line->failReason,
            ], $failed),
        ];

        return $this;
    }
}
