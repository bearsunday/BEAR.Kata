<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the data FakeSqlQuery serves.
 *
 * The dates are not shifted: nothing in the sales becomes stale with the passing days.
 *
 * Usage: php bin/seed.php
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$load = static function (string $name): array {
    $lines = file(dirname(__DIR__) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new RuntimeException('Cannot read var/fake/' . $name);
    }

    return array_map(
        static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
        $lines,
    );
};

$conn->beginTransaction();
$imports = $load('import.jsonl');
foreach ($imports as $row) {
    $conn->insert('imports', [
        'id' => $row['importId'],
        'file_name' => $row['fileName'],
        'uploaded_at' => (new DateTimeImmutable($row['uploadedAt']))->format('Y-m-d H:i:s'),
        'status' => $row['importStatus'],
    ]);
}

foreach ($load('importFile.jsonl') as $row) {
    $conn->insert('import_files', ['import_id' => $row['importId'], 'body' => $row['salesFile']]);
}

foreach ($load('importLine.jsonl') as $row) {
    $conn->insert('import_lines', [
        'import_id' => $row['importId'],
        'row_number' => $row['rowNumber'],
        'row_text' => $row['rowText'],
        'fail_reason' => $row['failReason'],
    ]);
}

$sales = $load('sale.jsonl');
foreach ($sales as $row) {
    $conn->insert('sales', [
        'sale_date' => $row['saleDate'],
        'receipt_number' => $row['receiptNumber'],
        'receipt_line_number' => $row['receiptLineNumber'],
        'product_name' => $row['productName'],
        'quantity' => $row['quantity'],
        'amount' => $row['amount'],
        'import_id' => $row['importId'],
        'row_number' => $row['rowNumber'],
    ]);
}

$conn->commit();
fwrite(STDOUT, sprintf("Seeded %d imports and %d sales.\n", count($imports), count($sales)));
