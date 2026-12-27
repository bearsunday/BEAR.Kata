<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use Aura\Sql\ExtendedPdo;
use PDO;
use RuntimeException;

use function copy;
use function dirname;
use function getenv;
use function is_file;
use function is_string;
use function preg_match;
use function str_replace;
use function substr;

/**
 * Fresh copies of the test database, so each test starts from the same data.
 *
 * The test database is var/db/test.sqlite3 (`composer sqlite:test`), or the MySQL database of EVENT_TEST_DSN
 * (`composer mysql:test`), whose copies are databases beside it on the same server.
 */
final class TestDb
{
    /** @return string The DSN of the copy */
    public function copy(string $name): string
    {
        $dsn = $this->dsn($name);
        if ($this->mysql() !== null) {
            $this->copyDatabase($this->mysql(), $dsn);

            return $dsn;
        }

        $test = dirname(__DIR__, 2) . '/var/db/test.sqlite3';
        if (! is_file($test)) {
            throw new RuntimeException('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($test, substr($dsn, 7));

        return $dsn;
    }

    /** @return string The DSN of the copy that copy($name) makes */
    public function dsn(string $name): string
    {
        $mysql = $this->mysql();
        if ($mysql === null) {
            return 'sqlite:' . dirname(__DIR__, 2) . "/var/db/{$name}.sqlite3";
        }

        $database = $this->database($mysql);

        return str_replace("dbname={$database}", "dbname={$database}_{$name}", $mysql);
    }

    public function connect(string $dsn): ExtendedPdo
    {
        return new ExtendedPdo($dsn, (string) getenv('EVENT_DB_USER'), (string) getenv('EVENT_DB_PASSWORD'));
    }

    private function mysql(): string|null
    {
        $dsn = getenv('EVENT_TEST_DSN');

        return is_string($dsn) && $dsn !== '' ? $dsn : null;
    }

    private function database(string $dsn): string
    {
        if (preg_match('/\Amysql:(?:.*;)?dbname=(\w+)(?:;|\z)/', $dsn, $matches) !== 1) {
            throw new RuntimeException('EVENT_TEST_DSN needs to be a DSN of MySQL whose dbname is letters, digits and underscores.');
        }

        return $matches[1];
    }

    private function copyDatabase(string $from, string $to): void
    {
        $source = $this->database($from);
        $copy = $this->database($to);
        $pdo = $this->connect($from);
        /** @var list<string> $tables */
        $tables = $pdo->fetchCol('SHOW TABLES');
        if ($tables === []) {
            throw new RuntimeException("No tables in {$source}. Run `composer mysql:test`.");
        }

        $pdo->exec("DROP DATABASE IF EXISTS {$copy}");
        $pdo->exec("CREATE DATABASE {$copy} CHARACTER SET utf8mb4");
        // Tables come in the order of their names, not of their foreign keys.
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            /** @var array{0: string, 1: string} $created */
            $created = $pdo->query("SHOW CREATE TABLE {$source}.{$table}")->fetch(PDO::FETCH_NUM);
            $pdo->exec("USE {$copy}");
            $pdo->exec($created[1]);
            $pdo->exec("INSERT INTO {$copy}.{$table} SELECT * FROM {$source}.{$table}");
        }
    }
}
