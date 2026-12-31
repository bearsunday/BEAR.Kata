<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the rows FakeSqlQuery serves.
 *
 * Usage: php bin/seed.php [--from-today]
 *
 * --from-today moves every date by the days since the "today" of var/fake, so that the due dates and holds make
 * sense on the day you try the app. The tests seed without it: they run with the clock of var/fake.
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

const TODAY = '2027-01-20';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$japan = new DateTimeZone('Asia/Tokyo');
$days = in_array('--from-today', $argv, true)
    ? (int) (new DateTimeImmutable(TODAY, $japan))->diff(new DateTimeImmutable('today', $japan))->format('%r%a')
    : 0;
$counts = [];
$conn->beginTransaction();
foreach (['member', 'book', 'loan', 'reservation'] as $table) {
    $lines = file(dirname(__DIR__) . "/var/fake/{$table}.jsonl", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        /** @var array<string, mixed> $row */
        $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        foreach ($row as $column => $value) {
            if ($days === 0 || $value === null || preg_match('/_(at|on)\z|\Ahold_/', $column) !== 1) {
                continue;
            }

            $row[$column] = (new DateTimeImmutable((string) $value))->modify("{$days} days")->format(strlen((string) $value) > 10 ? 'Y-m-d H:i:s.u' : 'Y-m-d');
        }

        $conn->insert("{$table}s", $row);
    }

    $counts[] = count($lines) . " {$table}s";
}

$conn->commit();
fwrite(STDOUT, 'Seeded ' . implode(', ', $counts) . ".\n");
