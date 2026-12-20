<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use MyVendor\SalesImport\Service\Import\SalesFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function mb_convert_encoding;

/** Story 1: which uploaded files are accepted, whatever Excel did to them. */
final class SalesFileTest extends TestCase
{
    private const string HEADER = "売上日,レシート番号,明細番号,商品名,数量,金額\r\n";
    private const string ROW = "2026-12-17,1,1,紅茶,1,500\r\n";

    /** @return array<string, array{string, string|null}> */
    public static function files(): array
    {
        return [
            'register CSV' => [self::HEADER . self::ROW, null],
            'UTF-8 with a BOM' => ["\xEF\xBB\xBF" . self::HEADER . self::ROW, null],
            'Shift_JIS' => [mb_convert_encoding(self::HEADER . self::ROW, 'CP932', 'UTF-8'), null],
            'nothing' => ['', SalesFile::EMPTY],
            'a BOM only' => ["\xEF\xBB\xBF", SalesFile::EMPTY],
            'the header only' => [self::HEADER, SalesFile::EMPTY],
            'an empty first line' => ["\r\n" . self::HEADER . self::ROW, SalesFile::BAD_HEADER],
            'spaces on the first line' => ["   \r\n" . self::HEADER . self::ROW, SalesFile::BAD_HEADER],
            'another header' => ["日付,品名,金額\r\n" . self::ROW, SalesFile::BAD_HEADER],
        ];
    }

    #[DataProvider('files')]
    public function testProblem(string $bytes, string|null $problem): void
    {
        $salesFile = new SalesFile();

        $this->assertSame($problem, $salesFile->problem($salesFile->toUtf8($bytes)));
    }

    public function testRowsAreKeyedByTheirLineAndSkipBlankLines(): void
    {
        $this->assertSame([2 => '2026-12-17,1,1,紅茶,1,500', 4 => 'x'], (new SalesFile())->rows(self::HEADER . self::ROW . "\r\nx\r\n"));
    }
}
