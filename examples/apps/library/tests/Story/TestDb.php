<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use RuntimeException;

use function copy;
use function dirname;
use function is_file;

/** Fresh copies of var/db/test.sqlite3 (`composer sqlite:test`), so each test starts from the same data. */
final class TestDb
{
    /** @return string The DSN of the copy */
    public function copy(string $name): string
    {
        $test = $this->path('test');
        if (! is_file($test)) {
            throw new RuntimeException('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($test, $this->path($name));

        return $this->dsn($name);
    }

    public function dsn(string $name): string
    {
        return 'sqlite:' . $this->path($name);
    }

    private function path(string $name): string
    {
        return dirname(__DIR__, 2) . "/var/db/{$name}.sqlite3";
    }
}
