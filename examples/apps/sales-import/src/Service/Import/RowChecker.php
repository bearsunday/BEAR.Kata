<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Import;

use function array_map;
use function checkdate;
use function count;
use function ltrim;
use function mb_strlen;
use function preg_match;
use function sprintf;
use function str_getcsv;
use function str_replace;
use function strlen;

/**
 * Reads one row of the register's CSV with the rules of stories.md.
 *
 * A row either becomes a SaleRow or gets the reason it cannot be imported; the first rule it breaks wins.
 */
final class RowChecker
{
    public const string WRONG_COLUMNS = '列が 6 つではありません。';
    public const string BAD_DATE = '売上日が日付として読めません。';
    public const string FUTURE_DATE = '売上日が今日より先です。';
    public const string NO_RECEIPT = 'レシート番号が空です。';
    public const string NO_LINE = '明細番号が空です。';
    public const string NO_PRODUCT = '商品名が空です。';
    public const string LONG_PRODUCT = '商品名が 50 文字を超えています。';
    public const string BAD_QUANTITY = '数量が整数ではありません。';
    public const string ZERO_QUANTITY = '数量が 0 です。';
    public const string LARGE_QUANTITY = '数量が 5 桁を超えています。';
    public const string BAD_AMOUNT = '金額が円の整数ではありません。';
    public const string LARGE_AMOUNT = '金額が 9 桁を超えています。';
    public const string SAME_ROW_TWICE = '同じファイルの中で、同じ明細が 2 回目に出ました。';
    private const int COLUMNS = 6;
    private const int MAX_PRODUCT_NAME = 50;
    private const int MAX_QUANTITY_DIGITS = 5;
    private const int MAX_AMOUNT_DIGITS = 9;
    private const string DATE = '#^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$#';

    /** An integer, with the thousands separators Excel adds */
    private const string INTEGER = '/^-?(\d{1,3}(,\d{3})+|\d+)$/';

    /** @param string $today The day the import runs, Y-m-d in Japan */
    public function check(string $text, string $today): SaleRow|string
    {
        $cols = str_getcsv($text, ',', '"', '');
        if (count($cols) !== self::COLUMNS) {
            return self::WRONG_COLUMNS;
        }

        [$date, $receipt, $line, $name, $quantity, $amount] = array_map('trim', array_map('strval', $cols));
        $saleDate = $this->date($date);
        if ($saleDate === null) {
            return self::BAD_DATE;
        }

        return match (true) {
            $saleDate > $today => self::FUTURE_DATE,
            $receipt === '' => self::NO_RECEIPT,
            $line === '' => self::NO_LINE,
            $name === '' => self::NO_PRODUCT,
            mb_strlen($name) > self::MAX_PRODUCT_NAME => self::LONG_PRODUCT,
            preg_match(self::INTEGER, $quantity) !== 1 => self::BAD_QUANTITY,
            $this->digits($quantity) > self::MAX_QUANTITY_DIGITS => self::LARGE_QUANTITY,
            $this->integer($quantity) === 0 => self::ZERO_QUANTITY,
            preg_match(self::INTEGER, $amount) !== 1 => self::BAD_AMOUNT,
            $this->digits($amount) > self::MAX_AMOUNT_DIGITS => self::LARGE_AMOUNT,
            default => new SaleRow($saleDate, $this->number($receipt), $this->number($line), $name, $this->integer($quantity), $this->integer($amount)),
        };
    }

    /** 2026-12-16, 2026/12/16 and 2026/1/5 as Y-m-d, or null */
    private function date(string $date): string|null
    {
        if (preg_match(self::DATE, $date, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    }

    /** A number of digits only loses its leading zeros, which Excel drops: 0012 and 12 are the same. */
    private function number(string $value): string
    {
        if (preg_match('/^\d+$/', $value) !== 1) {
            return $value;
        }

        $trimmed = ltrim($value, '0');

        return $trimmed === '' ? '0' : $trimmed;
    }

    /** The digits of an integer that matched INTEGER, without the sign, the separators and the leading zeros, counted before any cast */
    private function digits(string $value): int
    {
        return strlen(ltrim(str_replace(['-', ','], '', $value), '0'));
    }

    private function integer(string $value): int
    {
        return (int) str_replace(',', '', $value);
    }
}
