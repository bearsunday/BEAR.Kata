<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Import;

/** Reads the register's CSV as the app keeps it: UTF-8, with the header checked. */
interface SalesFileInterface
{
    /** The bytes of an uploaded file as UTF-8 text. */
    public function toUtf8(string $bytes): string;

    /** Why the file cannot be accepted (SalesFile::EMPTY, BAD_HEADER or TOO_LARGE), or null when it can. */
    public function problem(string $text): string|null;

    /**
     * The rows under the header, keyed by their line number in the file (the header is line 1). Blank lines are skipped.
     *
     * @return array<int, string>
     */
    public function rows(string $text): array;
}
