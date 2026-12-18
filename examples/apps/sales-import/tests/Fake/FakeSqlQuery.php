<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use DateTimeImmutable;
use DateTimeZone;
use MyVendor\SalesImport\Entity\Import;
use MyVendor\SalesImport\Entity\ImportFile;
use MyVendor\SalesImport\Entity\ImportLine;
use MyVendor\SalesImport\Entity\ProductSales;
use MyVendor\SalesImport\Factory\ImportFactory;
use MyVendor\SalesImport\Result\ImportOutcome;
use MyVendor\SalesImport\Result\MonthSales;
use Override;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;

use function array_filter;
use function array_is_list;
use function array_keys;
use function array_map;
use function array_values;
use function count;
use function dirname;
use function file;
use function implode;
use function in_array;
use function is_array;
use function json_decode;
use function krsort;
use function str_starts_with;
use function strcmp;
use function substr;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;
use const SORT_STRING;

/**
 * var/fake/*.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * The orders and the counts here are the ones of the SQL; change both together.
 *
 * @psalm-type ImportRow = array{importId: string, fileName: string, uploadedAt: string, importStatus: string}
 * @psalm-type ImportFileRow = array{importId: string, salesFile: string}
 * @psalm-type ImportLineRow = array{importId: string, rowNumber: int, rowText: string|null, failReason: string|null}
 * @psalm-type SaleRow = array{saleDate: string, receiptNumber: string, receiptLineNumber: string, productName: string, quantity: int, amount: int, importId: string, rowNumber: int}
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'import_add',
        'import_start',
        'import_finish',
        'import_cancel',
        'import_file_add',
        'import_file_delete',
        'import_file_purge_finished',
        'import_line_add',
        'import_line_delete_by_import',
        'sale_add',
        'sale_delete_by_import',
    ];
    private const string RFC3339_UTC = 'Y-m-d\TH:i:s\Z';

    /** @var list<ImportRow> */
    private array $imports;

    /** @var list<ImportFileRow> */
    private array $importFiles;

    /** @var list<ImportLineRow> */
    private array $importLines;

    /** @var list<SaleRow> */
    private array $sales;

    public function __construct(
        private readonly ImportFactory $importFactory,
    ) {
        $fakeDir = dirname(__DIR__, 2) . '/var/fake';
        $this->imports = $this->load($fakeDir . '/import.jsonl');
        $this->importFiles = $this->load($fakeDir . '/importFile.jsonl');
        $this->importLines = $this->load($fakeDir . '/importLine.jsonl');
        $this->sales = $this->load($fakeDir . '/sale.jsonl');
    }

    /** @return list<array<string, mixed>> */
    private function load(string $path): array
    {
        return array_map(
            static function (string $line) use ($path): array {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($row) || array_is_list($row)) {
                    throw new LogicException("FakeSqlQuery: a line of {$path} is not a JSON object: {$line}");
                }

                return $row;
            },
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): object|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'import_item' => $this->findImport((string) $values['importId']),
            'import_file_item' => $this->findImportFile((string) $values['importId']),
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return [];
        }

        return match ($sqlId) {
            'import_list_pending' => $this->pendingImports(),
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        return match ($postQueryClass) {
            AffectedRows::class => new AffectedRows($this->mutate($sqlId, $values)),
            ImportOutcome::class => $this->importOutcome($sqlId, (string) $values['importId']),
            MonthSales::class => $this->monthSales($sqlId, (string) $values['month']),
            default => throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->pageRows($sqlId));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->pageRows($sqlId), $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        $importId = (string) ($values['importId'] ?? '');
        switch ($sqlId) {
            case 'import_add':
                $uploadedAt = $values['uploadedAt'];
                $this->imports[] = [
                    'importId' => $importId,
                    'fileName' => (string) $values['fileName'],
                    'uploadedAt' => $uploadedAt instanceof DateTimeImmutable
                        ? $uploadedAt->setTimezone(new DateTimeZone('UTC'))->format(self::RFC3339_UTC)
                        : (string) $uploadedAt,
                    'importStatus' => 'waiting',
                ];

                return 1;

            case 'import_start':
                return $this->setStatus($importId, ['waiting', 'running'], 'running');

            case 'import_finish':
                return $this->setStatus($importId, ['running'], 'finished');

            case 'import_cancel':
                $before = count($this->imports);
                $this->imports = $this->reject($this->imports, static fn (array $i): bool => $i['importId'] === $importId && $i['importStatus'] === 'finished');

                return $before - count($this->imports);

            case 'import_file_add':
                $this->importFiles[] = ['importId' => $importId, 'salesFile' => (string) $values['salesFile']];

                return 1;

            case 'import_file_delete':
                $before = count($this->importFiles);
                $this->importFiles = $this->reject($this->importFiles, static fn (array $f): bool => $f['importId'] === $importId);

                return $before - count($this->importFiles);

            case 'import_file_purge_finished':
                $finished = array_map(
                    static fn (array $i): string => $i['importId'],
                    array_filter($this->imports, static fn (array $i): bool => $i['importStatus'] === 'finished'),
                );
                $before = count($this->importFiles);
                $this->importFiles = $this->reject($this->importFiles, static fn (array $f): bool => in_array($f['importId'], $finished, true));

                return $before - count($this->importFiles);

            case 'import_line_add':
                $this->importLines[] = [
                    'importId' => $importId,
                    'rowNumber' => (int) $values['rowNumber'],
                    'rowText' => $values['rowText'] === null ? null : (string) $values['rowText'],
                    'failReason' => $values['failReason'] === null ? null : (string) $values['failReason'],
                ];

                return 1;

            case 'import_line_delete_by_import':
                $before = count($this->importLines);
                $this->importLines = $this->reject($this->importLines, static fn (array $l): bool => $l['importId'] === $importId);

                return $before - count($this->importLines);

            case 'sale_add':
                // INSERT ... ON CONFLICT (sale_date, receipt_number, receipt_line_number) DO NOTHING
                $key = implode("\0", [$values['saleDate'], $values['receiptNumber'], $values['receiptLineNumber']]);
                foreach ($this->sales as $sale) {
                    if (implode("\0", [$sale['saleDate'], $sale['receiptNumber'], $sale['receiptLineNumber']]) === $key) {
                        return 0;
                    }
                }

                $this->sales[] = [
                    'saleDate' => (string) $values['saleDate'],
                    'receiptNumber' => (string) $values['receiptNumber'],
                    'receiptLineNumber' => (string) $values['receiptLineNumber'],
                    'productName' => (string) $values['productName'],
                    'quantity' => (int) $values['quantity'],
                    'amount' => (int) $values['amount'],
                    'importId' => $importId,
                    'rowNumber' => (int) $values['rowNumber'],
                ];

                return 1;

            case 'sale_delete_by_import':
                $before = count($this->sales);
                $this->sales = $this->reject($this->sales, static fn (array $s): bool => $s['importId'] === $importId);

                return $before - count($this->sales);

            default:
                throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'");
        }
    }

    /** @param list<string> $from */
    private function setStatus(string $importId, array $from, string $to): int
    {
        $affected = 0;
        foreach ($this->imports as $i => $import) {
            if ($import['importId'] !== $importId || ! in_array($import['importStatus'], $from, true)) {
                continue;
            }

            $this->imports[$i]['importStatus'] = $to;
            $affected++;
        }

        return $affected;
    }

    private function findImport(string $importId): Import|null
    {
        foreach ($this->imports as $import) {
            if ($import['importId'] === $importId) {
                return $this->toImport($import);
            }
        }

        return null;
    }

    private function findImportFile(string $importId): ImportFile|null
    {
        foreach ($this->importFiles as $file) {
            if ($file['importId'] === $importId) {
                return new ImportFile($file['importId'], $file['salesFile']);
            }
        }

        return null;
    }

    /** @return list<array{id: string}> import_list_pending.sql: running and waiting, oldest upload first */
    private function pendingImports(): array
    {
        $pending = array_values(array_filter(
            $this->imports,
            static fn (array $i): bool => in_array($i['importStatus'], ['running', 'waiting'], true),
        ));
        usort($pending, static fn (array $a, array $b): int => [$a['uploadedAt'], $a['importId']] <=> [$b['uploadedAt'], $b['importId']]);

        return array_map(static fn (array $i): array => ['id' => $i['importId']], $pending);
    }

    /** @param ImportRow $import */
    private function toImport(array $import): Import
    {
        $counts = $this->counts($import['importId']);

        return $this->importFactory->factory(
            $import['importId'],
            $import['fileName'],
            $import['uploadedAt'],
            $import['importStatus'],
            ...$counts,
        );
    }

    /** @return array{int, int, int} imported, duplicate, failed */
    private function counts(string $importId): array
    {
        $lines = array_filter($this->importLines, static fn (array $l): bool => $l['importId'] === $importId);

        return [
            count(array_filter($this->sales, static fn (array $s): bool => $s['importId'] === $importId)),
            count(array_filter($lines, static fn (array $l): bool => $l['failReason'] === null)),
            count(array_filter($lines, static fn (array $l): bool => $l['failReason'] !== null)),
        ];
    }

    /** import_line_list.sql: the sales of the import and its other rows, in file order */
    private function importOutcome(string $sqlId, string $importId): ImportOutcome
    {
        if ($sqlId !== 'import_line_list') {
            throw new LogicException("FakeSqlQuery: unknown outcome sqlId '{$sqlId}'");
        }

        $lines = [];
        foreach ($this->sales as $sale) {
            if ($sale['importId'] === $importId) {
                $lines[] = new ImportLine($sale['rowNumber'], ImportLine::IMPORTED, null, null);
            }
        }

        foreach ($this->importLines as $line) {
            if ($line['importId'] === $importId) {
                $lines[] = new ImportLine(
                    $line['rowNumber'],
                    $line['failReason'] === null ? ImportLine::DUPLICATE : ImportLine::FAILED,
                    $line['rowText'],
                    $line['failReason'],
                );
            }
        }

        usort($lines, static fn (ImportLine $a, ImportLine $b): int => $a->rowNumber <=> $b->rowNumber);

        return new ImportOutcome($lines);
    }

    /** month_item.sql: largest amount first, then the product name */
    private function monthSales(string $sqlId, string $month): MonthSales
    {
        if ($sqlId !== 'month_item') {
            throw new LogicException("FakeSqlQuery: unknown month sqlId '{$sqlId}'");
        }

        $byProduct = [];
        foreach ($this->sales as $sale) {
            if (! str_starts_with($sale['saleDate'], $month . '-')) {
                continue;
            }

            $byProduct[$sale['productName']] ??= [0, 0];
            $byProduct[$sale['productName']][0] += $sale['quantity'];
            $byProduct[$sale['productName']][1] += $sale['amount'];
        }

        $products = [];
        foreach ($byProduct as $name => [$quantity, $amount]) {
            $products[] = new ProductSales((string) $name, $quantity, $amount);
        }

        usort($products, static fn (ProductSales $a, ProductSales $b): int => $b->amount <=> $a->amount ?: strcmp($a->productName, $b->productName));

        return new MonthSales($products);
    }

    /**
     * The rows import_list.sql and month_list.sql return, with the column names of the SQL.
     *
     * @return list<array<string, mixed>>
     */
    private function pageRows(string $sqlId): array
    {
        return match ($sqlId) {
            'import_list' => $this->importListRows(),
            'month_list' => $this->monthListRows(),
            default => throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'"),
        };
    }

    /** @return list<array<string, mixed>> Latest upload first */
    private function importListRows(): array
    {
        $imports = $this->imports;
        usort($imports, static fn (array $a, array $b): int => [$b['uploadedAt'], $b['importId']] <=> [$a['uploadedAt'], $a['importId']]);

        return array_map(function (array $import): array {
            $finished = $import['importStatus'] === 'finished';
            [$imported, $duplicate, $failed] = $this->counts($import['importId']);

            return [
                'id' => $import['importId'],
                'file_name' => $import['fileName'],
                'uploaded_at' => $import['uploadedAt'],
                'status' => $import['importStatus'],
                'imported_count' => $finished ? $imported : null,
                'duplicate_count' => $finished ? $duplicate : null,
                'failed_count' => $finished ? $failed : null,
            ];
        }, $imports);
    }

    /** @return list<array{month: string, month_total: int}> Latest month first */
    private function monthListRows(): array
    {
        $totals = [];
        foreach ($this->sales as $sale) {
            $month = substr($sale['saleDate'], 0, 7);
            $totals[$month] = ($totals[$month] ?? 0) + $sale['amount'];
        }

        krsort($totals, SORT_STRING);

        return array_map(
            static fn (string $month): array => ['month' => $month, 'month_total' => $totals[$month]],
            array_map('strval', array_keys($totals)),
        );
    }

    /**
     * @param list<T>           $rows
     * @param callable(T): bool $matches
     *
     * @return list<T>
     *
     * @template T
     */
    private function reject(array $rows, callable $matches): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => ! $matches($row)));
    }
}
