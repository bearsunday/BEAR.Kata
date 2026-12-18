<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Factory;

use MyVendor\SalesImport\Entity\Import;
use MyVendor\SalesImport\Entity\ImportStatus;

use function array_map;
use function str_contains;
use function str_replace;

final readonly class ImportFactory
{
    public function factory(
        string $id,
        string $fileName,
        string $uploadedAt,
        string $status,
        int|null $importedCount,
        int|null $duplicateCount,
        int|null $failedCount,
    ): Import {
        $importStatus = ImportStatus::from($status);
        $finished = $importStatus === ImportStatus::Finished;

        return new Import(
            $id,
            $fileName,
            $this->rfc3339($uploadedAt),
            $importStatus,
            $finished ? (int) $importedCount : null,
            $finished ? (int) $duplicateCount : null,
            $finished ? (int) $failedCount : null,
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Import>
     */
    public function fromRows(array $rows): array
    {
        return array_map(fn (array $row): Import => $this->factory(
            (string) $row['id'],
            (string) $row['file_name'],
            (string) $row['uploaded_at'],
            (string) $row['status'],
            $row['imported_count'] === null ? null : (int) $row['imported_count'],
            $row['duplicate_count'] === null ? null : (int) $row['duplicate_count'],
            $row['failed_count'] === null ? null : (int) $row['failed_count'],
        ), $rows);
    }

    /** A database DATETIME (`2026-12-17 12:30:00`, stored in UTC) as RFC 3339. */
    private function rfc3339(string $dateTime): string
    {
        if (str_contains($dateTime, 'T')) {
            return $dateTime;
        }

        return str_replace(' ', 'T', $dateTime) . 'Z';
    }
}
