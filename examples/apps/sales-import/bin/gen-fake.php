<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (import.jsonl, importFile.jsonl, importLine.jsonl, sale.jsonl, rows of the
 * database) and one response sample per state (<schema>.json).
 *
 * Deterministic: mt_srand(42), a fixed "today" (2026-12-18 in Japan) and no use of the local time zone.
 * The register writes the CSV files; the finished imports are run here with the rules of stories.md, so the
 * tables hold what the app would hold after running them.
 */

mt_srand(42);

const TODAY = '2026-12-18';
const PER_PAGE = 20;
const HEADER = '売上日,レシート番号,明細番号,商品名,数量,金額';

$utc = new DateTimeZone('UTC');
$jst = new DateTimeZone('Asia/Tokyo');
$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);

$uuid = static fn (): string => sprintf(
    '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff),
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
);

// -------- What the shop sells: [productName, price, weight] --------
$products = [
    ['ブレンドコーヒー', 550, 10],
    ['カフェラテ', 600, 8],
    ['クロワッサン', 320, 7],
    ['本日のケーキ', 580, 5],
    ['サンドイッチ', 700, 4],
    ['カフェモカ', 650, 3],
    ['アイスコーヒー', 550, 3],
    ['シナモンロール', 350, 3],
    ['紅茶', 500, 2],
    ['ベーグル', 380, 2],
    ['スコーン', 300, 2],
    ['コーヒー豆 200g', 1500, 1],
];
$bag = [];
foreach ($products as $i => [, , $weight]) {
    $bag = array_merge($bag, array_fill(0, $weight, $i));
}

/**
 * The register's rows of one day: [saleDate, receiptNumber, receiptLineNumber, productName, quantity, amount].
 *
 * @return list<list<string|int>>
 */
$dayRows = static function (string $date, int $receipts, string $prefix = '') use ($products, $bag): array {
    $rows = [];
    for ($r = 1; $r <= $receipts; $r++) {
        $receipt = $prefix . sprintf('%04d', $r);
        $isReturn = mt_rand(1, 40) === 1;
        $lines = $isReturn ? 1 : mt_rand(1, 3);
        for ($l = 1; $l <= $lines; $l++) {
            [$name, $price] = $products[$bag[mt_rand(0, count($bag) - 1)]];
            $quantity = $isReturn ? -1 : (mt_rand(1, 5) === 1 ? 2 : 1);
            $rows[] = [$date, $receipt, (string) $l, $name, $quantity, $quantity * $price];
        }
    }

    return $rows;
};

/** The register writes 2026-12-16 and keeps the zeros. */
$registerCsv = static function (array $rows): string {
    $lines = [HEADER];
    foreach ($rows as $row) {
        $lines[] = is_string($row) ? $row : implode(',', $row);
    }

    return implode("\r\n", $lines) . "\r\n";
};

/** Excel writes 2026/12/16, drops the leading zeros of numbers, and adds thousands separators. */
$excelCsv = static function (array $rows): string {
    $lines = [HEADER];
    foreach ($rows as [$date, $receipt, $line, $name, $quantity, $amount]) {
        $amountText = abs($amount) >= 1000 ? '"' . number_format($amount) . '"' : (string) $amount;
        $lines[] = implode(',', [str_replace('-', '/', $date), ltrim($receipt, '0'), ltrim($line, '0'), $name, $quantity, $amountText]);
    }

    return implode("\r\n", $lines) . "\r\n";
};

// -------- The files the manager uploaded, oldest first --------
$uploads = []; // [fileName, uploadedAt (Japan, Y-m-d H:i), csv, status]

// The manager started on 2026-12-01 by uploading the past months, one file a month.
$start = new DateTimeImmutable('2025-04-01', $utc);
for ($m = 0; $m < 20; $m++) {
    $month = $start->modify("+{$m} months");
    $rows = [];
    $days = (int) $month->format('t');
    for ($d = 1; $d <= $days; $d++) {
        $rows = array_merge($rows, $dayRows($month->format('Y-m-') . sprintf('%02d', $d), mt_rand(2, 4)));
    }

    if ($month->format('Y-m') === '2025-08') {
        // Three rows the register wrote badly; nobody fixed them.
        $rows[] = '2025-08-31,0099,,ブレンドコーヒー,1,550';
        $rows[] = '2025-08-31,0098,1,季節のタルト（いちじくとカシス）とホットの紅茶の午後のセット、焼き菓子をひとつ選べます（店内でお召し上がりの方のみ）,1,1450';
        $rows[] = '2025-08-31,0097,1,ブレンドコーヒー,1.5,825';
    }

    $uploads[] = ['sales-' . $month->format('Y-m') . '.csv', sprintf('2026-12-01 10:%02d', $m * 2), $registerCsv($rows), 'finished'];
}

// Then one file a day, uploaded the next evening.
$december = [];
for ($d = 1; $d <= 17; $d++) {
    $date = sprintf('2026-12-%02d', $d);
    // The 16th is a busy day, so its file has enough rows for the bad ones below.
    $december[$d] = $dayRows($date, $d === 16 ? 8 : mt_rand(2, 4));
}

for ($d = 1; $d <= 14; $d++) {
    $uploads[] = [sprintf('sales-202612%02d.csv', $d), sprintf('2026-12-%02d 21:%02d', $d + 1, mt_rand(0, 30)), $registerCsv($december[$d]), 'finished'];
}

// The 15th was uploaded twice by mistake.
$uploads[] = ['sales-20261215.csv', '2026-12-16 21:20', $registerCsv($december[15]), 'finished'];
$uploads[] = ['sales-20261215.csv', '2026-12-16 21:25', $registerCsv($december[15]), 'finished'];

// The 16th had rows the register wrote badly; the manager fixed them in Excel and uploaded the whole file again.
$bad = $december[16];
$corrupt = [
    1 => static fn (array $r): string => implode(',', [$r[0], $r[1], $r[2], $r[3], 0, 0]),
    4 => static fn (array $r): string => implode(',', ['2026-12-32', $r[1], $r[2], $r[3], $r[4], $r[5]]),
    6 => static fn (array $r): string => implode(',', ['2026-12-26', $r[1], $r[2], $r[3], $r[4], $r[5]]),
    8 => static fn (array $r): string => implode(',', [$r[0], $r[1], $r[2], '', $r[4], $r[5]]),
    10 => static fn (array $r): string => implode(',', [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5] . '円']),
    12 => static fn (array $r): string => implode(',', [$r[0], $r[1], $r[2], $r[3], $r[4]]),
];
foreach ($corrupt as $i => $fn) {
    $bad[$i] = $fn($december[16][$i]);
}

array_splice($bad, 3, 0, [$december[16][2]]); // the same row twice in one file
$uploads[] = ['sales-20261216.csv', '2026-12-17 21:30', $registerCsv($bad), 'finished'];
$uploads[] = ['sales-20261216-fixed.csv', '2026-12-17 21:40', $excelCsv($december[16]), 'finished'];

// This morning: the 17th is being imported, and the takeout register's file waits.
$uploads[] = ['sales-20261217.csv', '2026-12-18 09:05', $registerCsv($december[17]), 'running'];
$uploads[] = ['sales-20261217-takeout.csv', '2026-12-18 09:15', $registerCsv($dayRows('2026-12-17', 4, 'T')), 'waiting'];

// -------- Run the finished imports with the rules of stories.md --------
$isInteger = static fn (string $v): bool => preg_match('/^-?(\d{1,3}(,\d{3})+|\d+)$/', $v) === 1;
$toInt = static fn (string $v): int => (int) str_replace(',', '', $v);
$number = static fn (string $v): string => preg_match('/^\d+$/', $v) === 1 ? (ltrim($v, '0') === '' ? '0' : ltrim($v, '0')) : $v;

/** @return string|null the reason, or null when the row can be imported */
$check = static function (array $cols, string $runDate) use ($isInteger): string|null {
    if (count($cols) !== 6) {
        return '列が 6 つではありません。';
    }

    [$date, $receipt, $line, $name, $quantity, $amount] = array_map('trim', $cols);
    if (preg_match('#^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$#', $date, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return '売上日が日付として読めません。';
    }

    if (sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) > $runDate) {
        return '売上日が今日より先です。';
    }

    if ($receipt === '') {
        return 'レシート番号が空です。';
    }

    if ($line === '') {
        return '明細番号が空です。';
    }

    if ($name === '') {
        return '商品名が空です。';
    }

    if (mb_strlen($name) > 50) {
        return '商品名が 50 文字を超えています。';
    }

    if (! $isInteger($quantity)) {
        return '数量が整数ではありません。';
    }

    if ($quantity === '0') {
        return '数量が 0 です。';
    }

    if (! $isInteger($amount)) {
        return '金額が円の整数ではありません。';
    }

    return null;
};

$imports = [];
$importFiles = [];
$importLines = [];
$sales = [];
$saleKeys = [];
foreach ($uploads as [$fileName, $uploadedJst, $csv, $status]) {
    $uploadedAt = new DateTimeImmutable($uploadedJst, $jst);
    $importId = $uuid();
    $imports[] = [
        'importId' => $importId,
        'fileName' => $fileName,
        'uploadedAt' => $uploadedAt->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
        'importStatus' => $status,
    ];
    if ($status !== 'finished') {
        $importFiles[] = ['importId' => $importId, 'salesFile' => $csv];
        continue;
    }

    $runDate = $uploadedAt->format('Y-m-d');
    $seen = [];
    foreach (preg_split('/\r\n|\n/', $csv) as $i => $text) {
        $rowNumber = $i + 1;
        if ($rowNumber === 1 || trim($text) === '') {
            continue;
        }

        $cols = str_getcsv($text, ',', '"', '');
        $reason = $check($cols, $runDate);
        if ($reason === null) {
            [$date, $receipt, $line, $name, $quantity, $amount] = array_map('trim', $cols);
            preg_match('#^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$#', $date, $m);
            $saleDate = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
            $key = implode("\0", [$saleDate, $number($receipt), $number($line)]);
            if (isset($seen[$key])) {
                $reason = '同じファイルの中で、同じ明細が 2 回目に出ました。';
            } elseif (isset($saleKeys[$key])) {
                $seen[$key] = true;
                $importLines[] = ['importId' => $importId, 'rowNumber' => $rowNumber, 'rowText' => null, 'failReason' => null];
                continue;
            } else {
                $seen[$key] = true;
                $saleKeys[$key] = true;
                $sales[] = [
                    'saleDate' => $saleDate,
                    'receiptNumber' => $number($receipt),
                    'receiptLineNumber' => $number($line),
                    'productName' => $name,
                    'quantity' => $toInt($quantity),
                    'amount' => $toInt($amount),
                    'importId' => $importId,
                    'rowNumber' => $rowNumber,
                ];
                continue;
            }
        }

        $importLines[] = ['importId' => $importId, 'rowNumber' => $rowNumber, 'rowText' => $text, 'failReason' => $reason];
    }
}

// -------- Projections (the response samples) --------
$counts = static function (array $import) use ($sales, $importLines): array {
    if ($import['importStatus'] !== 'finished') {
        return ['importedCount' => null, 'duplicateCount' => null, 'failedCount' => null];
    }

    $id = $import['importId'];
    $lines = array_filter($importLines, static fn (array $l): bool => $l['importId'] === $id);

    return [
        'importedCount' => count(array_filter($sales, static fn (array $s): bool => $s['importId'] === $id)),
        'duplicateCount' => count(array_filter($lines, static fn (array $l): bool => $l['failReason'] === null)),
        'failedCount' => count(array_filter($lines, static fn (array $l): bool => $l['failReason'] !== null)),
    ];
};

$newestFirst = $imports;
usort($newestFirst, static fn (array $a, array $b): int => [$b['uploadedAt'], $b['importId']] <=> [$a['uploadedAt'], $a['importId']]);
$importListPage = static fn (int $page): array => [
    'page' => $page,
    'lastPage' => (int) ceil(count($newestFirst) / PER_PAGE),
    'imports' => array_map(
        static fn (array $i): array => $i + $counts($i),
        array_slice($newestFirst, ($page - 1) * PER_PAGE, PER_PAGE),
    ),
];

$importSample = static function (string $fileName, string $uploadedAt) use ($imports, $importLines, $counts): array {
    $import = array_values(array_filter($imports, static fn (array $i): bool => $i['fileName'] === $fileName && str_starts_with($i['uploadedAt'], $uploadedAt)))[0];
    $failed = array_values(array_filter($importLines, static fn (array $l): bool => $l['importId'] === $import['importId'] && $l['failReason'] !== null));
    usort($failed, static fn (array $a, array $b): int => $a['rowNumber'] <=> $b['rowNumber']);

    return $import + $counts($import) + [
        'failedRows' => array_map(static fn (array $l): array => [
            'rowNumber' => $l['rowNumber'],
            'rowText' => $l['rowText'],
            'failReason' => $l['failReason'],
        ], $failed),
    ];
};

$monthTotals = [];
foreach ($sales as $s) {
    $month = substr($s['saleDate'], 0, 7);
    $monthTotals[$month] = ($monthTotals[$month] ?? 0) + $s['amount'];
}

krsort($monthTotals, SORT_STRING);
$months = array_map(static fn (string $m, int $t): array => ['month' => $m, 'monthTotal' => $t], array_keys($monthTotals), $monthTotals);
$monthListPage = static fn (int $page): array => [
    'page' => $page,
    'lastPage' => (int) ceil(count($months) / PER_PAGE),
    'months' => array_slice($months, ($page - 1) * PER_PAGE, PER_PAGE),
];

$monthSample = static function (string $month) use ($sales, $monthTotals): array {
    $byProduct = [];
    foreach ($sales as $s) {
        if (! str_starts_with($s['saleDate'], $month)) {
            continue;
        }

        $byProduct[$s['productName']] ??= ['productName' => $s['productName'], 'quantity' => 0, 'amount' => 0];
        $byProduct[$s['productName']]['quantity'] += $s['quantity'];
        $byProduct[$s['productName']]['amount'] += $s['amount'];
    }

    // The order of products with the same amount is not decided; the sample breaks ties by name.
    usort($byProduct, static fn (array $a, array $b): int => [$b['amount'], $a['productName']] <=> [$a['amount'], $b['productName']]);

    return ['month' => $month, 'monthTotal' => $monthTotals[$month], 'products' => array_values($byProduct)];
};

// -------- Write --------
$write = static function (string $name, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
};
$writeTable = static function (string $name, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $name, $lines);
};

$writeTable('import.jsonl', $imports);
$writeTable('importFile.jsonl', $importFiles);
$writeTable('importLine.jsonl', $importLines);
$writeTable('sale.jsonl', $sales);
$write('importList.json', $importListPage(1));
$write('importList.page2.json', $importListPage(2));
$write('import.json', $importSample('sales-20261216.csv', '2026-12-17'));
$write('import.allDuplicate.json', $importSample('sales-20261215.csv', '2026-12-16T12:25'));
$write('import.waiting.json', $importSample('sales-20261217-takeout.csv', '2026-12-18'));
$write('import.running.json', $importSample('sales-20261217.csv', '2026-12-18'));
$write('monthList.json', $monthListPage(1));
$write('monthList.page2.json', $monthListPage(2));
$write('month.json', $monthSample('2026-11'));

printf("imports=%d sales=%d importLines=%d months=%d\n", count($imports), count($sales), count($importLines), count($months));
