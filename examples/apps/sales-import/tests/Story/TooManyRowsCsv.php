<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use MyVendor\SalesImport\Service\Import\SalesFile;

use function dirname;
use function file_put_contents;
use function implode;
use function is_dir;
use function is_file;
use function mkdir;
use function sprintf;
use function unlink;

/** A register CSV with one row more than an import takes, written for the tests that upload it and removed after them. */
final class TooManyRowsCsv
{
    /** Relative to the app, as a story names its files */
    public const string PATH = 'var/tmp/too-many-rows.csv';

    /** @return string The absolute path of the file */
    public function write(): string
    {
        $file = $this->file();
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }

        $csv = implode(',', SalesFile::HEADER) . "\r\n";
        for ($receipt = 1; $receipt <= SalesFile::MAX_ROWS + 1; $receipt++) {
            $csv .= sprintf("2026-12-17,B%05d,1,紅茶,1,500\r\n", $receipt);
        }

        file_put_contents($file, $csv);

        return $file;
    }

    public function remove(): void
    {
        if (! is_file($this->file())) {
            return;
        }

        unlink($this->file());
    }

    private function file(): string
    {
        return dirname(__DIR__, 2) . '/' . self::PATH;
    }
}
