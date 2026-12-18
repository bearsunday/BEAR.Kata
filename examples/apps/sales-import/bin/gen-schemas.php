<?php

declare(strict_types=1);

/**
 * Observes var/fake/ (tables *.jsonl, samples *.json) and writes one response schema per ALPS state to var/json_schema/.
 * String lengths and integer minimums come from the data; enum, format, pattern and nullability are declared here.
 */

$fake = dirname(__DIR__) . '/var/fake';
$out = dirname(__DIR__) . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const STATUSES = ['waiting', 'running', 'finished'];
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
const MONTH = '^[0-9]{4}-(0[1-9]|1[0-2])$';
const PER_PAGE = 20;

function ceilToNice(int $n): int
{
    foreach ([50, 100, 200, 500, 1000] as $boundary) {
        if ($n <= $boundary) {
            return $boundary;
        }
    }

    return (int) (ceil($n * 1.5 / 1000) * 1000);
}

/** @return list<int> */
function lengths(array $rows, string $key): array
{
    $values = array_filter(array_column($rows, $key), static fn ($v): bool => $v !== null);

    return array_map(static fn ($v): int => mb_strlen((string) $v), array_values($values));
}

function nulls(array $rows, string $key): int
{
    return count(array_filter($rows, static fn (array $r): bool => $r[$key] === null));
}

function str(array $rows, string $key, string $description): array
{
    $lengths = lengths($rows, $key);

    return [
        'type' => nulls($rows, $key) > 0 ? ['string', 'null'] : 'string',
        'description' => $description,
        // The shortest value seen says only that the field is never empty; the lower bound an input allows is 1
        'minLength' => min(1, min($lengths)),
        'maxLength' => ceilToNice(max($lengths)),
    ];
}

$loadTable = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fake . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);
$imports = $loadTable('import.jsonl');
$sales = $loadTable('sale.jsonl');
$importLines = $loadTable('importLine.jsonl');
$failedLines = array_values(array_filter($importLines, static fn (array $l): bool => $l['failReason'] !== null));

$importId = ['type' => 'string', 'description' => 'Import ID', 'pattern' => UUID];
$fileName = str($imports, 'fileName', 'Name of the uploaded file');
// A file name is whatever the browser sends; the observed length only says it is short.
$fileName['maxLength'] = 255;
$uploadedAt = ['type' => 'string', 'description' => 'Upload time in UTC', 'format' => 'date-time'];
$importStatus = ['type' => 'string', 'description' => 'waiting, running or finished', 'enum' => STATUSES];
$count = static fn (string $description): array => ['type' => ['integer', 'null'], 'description' => $description . '; null until the import finishes', 'minimum' => 0];
$page = ['type' => 'integer', 'description' => 'Page number', 'minimum' => 1];
$lastPage = ['type' => 'integer', 'description' => 'Last page number', 'minimum' => 1];
$month = ['type' => 'string', 'description' => 'Month, YYYY-MM', 'pattern' => MONTH];
$monthTotal = ['type' => 'integer', 'description' => 'Sum of the amounts of the month in yen; returns are subtracted'];
$importFields = [
    'importId' => $importId,
    'fileName' => $fileName,
    'uploadedAt' => $uploadedAt,
    'importStatus' => $importStatus,
    'importedCount' => $count('Rows that went into the sales'),
    'duplicateCount' => $count('Rows another import had already brought in'),
    'failedCount' => $count('Rows that could not be imported'),
];
$importRequired = array_keys($importFields);

$schemas = [
    'importList.json' => [
        '$schema' => DRAFT,
        'title' => 'ImportList',
        'description' => 'Imports, latest upload first, 20 per page.',
        'type' => 'object',
        'required' => ['page', 'lastPage', 'imports'],
        'properties' => [
            'page' => $page,
            'lastPage' => $lastPage,
            'imports' => [
                'type' => 'array',
                'maxItems' => PER_PAGE,
                'items' => ['type' => 'object', 'required' => $importRequired, 'properties' => $importFields],
            ],
        ],
    ],
    'import.json' => [
        '$schema' => DRAFT,
        'title' => 'Import',
        'description' => 'One import with its counts and every row that could not be imported, in file order.',
        'type' => 'object',
        'required' => [...$importRequired, 'failedRows'],
        'properties' => $importFields + [
            'failedRows' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'required' => ['rowNumber', 'rowText', 'failReason'],
                    'properties' => [
                        'rowNumber' => ['type' => 'integer', 'description' => 'Line in the file; the header is line 1', 'minimum' => min(array_column($failedLines, 'rowNumber'))],
                        // A line is as long as the file makes it; no upper bound.
                        'rowText' => ['type' => 'string', 'description' => 'The line as it was in the file', 'minLength' => 1],
                        'failReason' => str($failedLines, 'failReason', 'Why the row could not be imported'),
                    ],
                ],
            ],
        ],
    ],
    'monthList.json' => [
        '$schema' => DRAFT,
        'title' => 'MonthList',
        'description' => 'Months with sales, latest first, 20 per page.',
        'type' => 'object',
        'required' => ['page', 'lastPage', 'months'],
        'properties' => [
            'page' => $page,
            'lastPage' => $lastPage,
            'months' => [
                'type' => 'array',
                'maxItems' => PER_PAGE,
                'items' => [
                    'type' => 'object',
                    'required' => ['month', 'monthTotal'],
                    'properties' => ['month' => $month, 'monthTotal' => $monthTotal],
                ],
            ],
        ],
    ],
    'month.json' => [
        '$schema' => DRAFT,
        'title' => 'Month',
        'description' => 'Quantity and amount per product in one month, largest amount first.',
        'type' => 'object',
        'required' => ['month', 'monthTotal', 'products'],
        'properties' => [
            'month' => $month,
            'monthTotal' => $monthTotal,
            'products' => [
                'type' => 'array',
                'minItems' => 1,
                'items' => [
                    'type' => 'object',
                    'required' => ['productName', 'quantity', 'amount'],
                    'properties' => [
                        // The input rule caps product names at 50 characters
                        'productName' => ['maxLength' => 50] + str($sales, 'productName', 'Product name'),
                        'quantity' => ['type' => 'integer', 'description' => 'Sum of the quantities; returns are subtracted'],
                        'amount' => ['type' => 'integer', 'description' => 'Sum of the amounts in yen; returns are subtracted'],
                    ],
                ],
            ],
        ],
    ],
];

foreach ($schemas as $name => $schema) {
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "$name\n";
}

$obs = "# Fake data observations\n\n";
foreach (['import' => [$imports, ['fileName']], 'sale' => [$sales, ['productName']], 'failed importLine' => [$failedLines, ['rowText', 'failReason']]] as $label => [$rows, $keys]) {
    $obs .= "## $label (" . count($rows) . " rows)\n";
    foreach ($keys as $key) {
        $lengths = lengths($rows, $key);
        $obs .= sprintf("- `%s`: min_len=%d max_len=%d nulls=%d\n", $key, min($lengths), max($lengths), nulls($rows, $key));
    }

    $obs .= "\n";
}

$obs .= sprintf("## sale amounts\n- `quantity`: min=%d max=%d\n- `amount`: min=%d max=%d\n", min(array_column($sales, 'quantity')), max(array_column($sales, 'quantity')), min(array_column($sales, 'amount')), max(array_column($sales, 'amount')));
file_put_contents($fake . '/observations.md', $obs);
