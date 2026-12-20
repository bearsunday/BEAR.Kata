<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Import;

use Override;

use function array_map;
use function count;
use function mb_check_encoding;
use function mb_convert_encoding;
use function preg_split;
use function str_getcsv;
use function str_starts_with;
use function substr;
use function trim;

/**
 * Excel saves a CSV in Shift_JIS (CP932) or in UTF-8 with a BOM; both are read.
 *
 * The limits are constants because #[InputFile] reads MAX_BYTES and EXTENSIONS.
 */
final class SalesFile implements SalesFileInterface
{
    public const array HEADER = ['売上日', 'レシート番号', '明細番号', '商品名', '数量', '金額'];
    public const int MAX_ROWS = 10_000;
    public const int MAX_BYTES = 2_097_152;
    public const array EXTENSIONS = ['csv', 'CSV', 'Csv'];

    public const string EMPTY = 'empty';
    public const string BAD_HEADER = 'badHeader';
    public const string TOO_LARGE = 'tooLarge';
    private const string BOM = "\xEF\xBB\xBF";

    #[Override]
    public function toUtf8(string $bytes): string
    {
        if (str_starts_with($bytes, self::BOM)) {
            $bytes = substr($bytes, 3);
        }

        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }

        // mbstring returns false only for an encoding it does not know; it knows CP932.
        return (string) mb_convert_encoding($bytes, 'UTF-8', 'CP932');
    }

    #[Override]
    public function problem(string $text): string|null
    {
        if (trim($text) === '') {
            return self::EMPTY;
        }

        // An empty first line is a missing header: str_getcsv() reads it as one null cell.
        $header = array_map(
            static fn (string|null $cell): string => trim($cell ?? ''),
            str_getcsv($this->lines($text)[0], ',', '"', ''),
        );
        if ($header !== self::HEADER) {
            return self::BAD_HEADER;
        }

        $rows = $this->rows($text);
        if ($rows === []) {
            return self::EMPTY;
        }

        return count($rows) > self::MAX_ROWS ? self::TOO_LARGE : null;
    }

    /** {@inheritDoc} */
    #[Override]
    public function rows(string $text): array
    {
        $rows = [];
        foreach ($this->lines($text) as $i => $line) {
            if ($i === 0 || trim($line) === '') {
                continue;
            }

            $rows[$i + 1] = $line;
        }

        return $rows;
    }

    /** @return non-empty-list<string> */
    private function lines(string $text): array
    {
        /** @var non-empty-list<string> $lines A string always splits into one line or more */
        $lines = preg_split('/\r\n|\n|\r/', $text);

        return $lines;
    }
}
