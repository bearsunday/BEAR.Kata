<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Import;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use MyVendor\SalesImport\Exception\ImportFileNotFoundException;
use MyVendor\SalesImport\Query\ImportCommandInterface;
use MyVendor\SalesImport\Query\ImportFileQueryInterface;
use MyVendor\SalesImport\Query\ImportLineCommandInterface;
use MyVendor\SalesImport\Query\SaleCommandInterface;

use function is_string;

/** Runs one import: every row of the file goes into the sales, is counted as already there, or is kept with its reason. */
final readonly class SalesImporter
{
    private const string JAPAN = 'Asia/Tokyo';

    public function __construct(
        private ImportFileQueryInterface $importFile,
        private ImportCommandInterface $importCmd,
        private ImportLineCommandInterface $importLineCmd,
        private SaleCommandInterface $saleCmd,
        private RowChecker $rowChecker,
        private SalesFileInterface $salesFile,
        private DateTimeInterface $now,
    ) {
    }

    /** Call inside one transaction: the sales of a file go in all together or not at all. */
    public function import(string $importId): void
    {
        $file = $this->importFile->item($importId);
        if ($file === null) {
            throw new ImportFileNotFoundException($importId);
        }

        $today = DateTimeImmutable::createFromInterface($this->now)->setTimezone(new DateTimeZone(self::JAPAN))->format('Y-m-d');
        $seen = [];
        foreach ($this->salesFile->rows($file->salesFile) as $rowNumber => $text) {
            $row = $this->rowChecker->check($text, $today);
            if (! is_string($row) && isset($seen[$row->key()])) {
                $row = RowChecker::SAME_ROW_TWICE;
            }

            if (is_string($row)) {
                $this->importLineCmd->add($importId, $rowNumber, $text, $row);
                continue;
            }

            $seen[$row->key()] = true;
            $added = $this->saleCmd->add(
                $row->saleDate,
                $row->receiptNumber,
                $row->receiptLineNumber,
                $row->productName,
                $row->quantity,
                $row->amount,
                $importId,
                $rowNumber,
            );
            if ($added->isAffected()) {
                continue;
            }

            $this->importLineCmd->add($importId, $rowNumber, null, null);
        }

        $this->importCmd->finish($importId);
    }
}
