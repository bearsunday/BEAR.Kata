<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use RuntimeException;

use function copy;
use function dirname;
use function is_file;

/** Fresh copies of var/db/test.sqlite3 (`composer sqlite:test`), so each test starts from the same data. */
final class TestDb
{
    /** @return string The path of the copy, var/db/$name */
    public function copy(string $name): string
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            throw new RuntimeException('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        $db = $dbDir . '/' . $name;
        copy($dbDir . '/test.sqlite3', $db);

        return $db;
    }
}
