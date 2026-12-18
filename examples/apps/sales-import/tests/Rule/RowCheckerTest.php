<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use MyVendor\SalesImport\Service\Import\RowChecker;
use MyVendor\SalesImport\Service\Import\SaleRow;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/** The rows stories.md says cannot be imported, and the forms Excel writes that can. */
final class RowCheckerTest extends TestCase
{
    private const string TODAY = '2026-12-18';

    #[DataProvider('failedRows')]
    public function testARowThatCannotBeImportedGetsItsReason(string $row, string $reason): void
    {
        $this->assertSame($reason, (new RowChecker())->check($row, self::TODAY));
    }

    /** @return array<string, array{string, string}> */
    public static function failedRows(): array
    {
        return [
            'five columns' => ['2026-12-17,1,1,紅茶,1', RowChecker::WRONG_COLUMNS],
            'seven columns' => ['2026-12-17,1,1,紅茶,1,500,x', RowChecker::WRONG_COLUMNS],
            'not a date' => ['2026-02-30,1,1,紅茶,1,500', RowChecker::BAD_DATE],
            'a word for a date' => ['昨日,1,1,紅茶,1,500', RowChecker::BAD_DATE],
            'after today' => ['2026-12-19,1,1,紅茶,1,500', RowChecker::FUTURE_DATE],
            'no receipt number' => ['2026-12-17,,1,紅茶,1,500', RowChecker::NO_RECEIPT],
            'no line number' => ['2026-12-17,1, ,紅茶,1,500', RowChecker::NO_LINE],
            'no product name' => ['2026-12-17,1,1,,1,500', RowChecker::NO_PRODUCT],
            'product name of 51 characters' => ['2026-12-17,1,1,' . str_repeat('茶', 51) . ',1,500', RowChecker::LONG_PRODUCT],
            'quantity with a fraction' => ['2026-12-17,1,1,紅茶,1.5,750', RowChecker::BAD_QUANTITY],
            'quantity 0' => ['2026-12-17,1,1,紅茶,0,0', RowChecker::ZERO_QUANTITY],
            'amount with a unit' => ['2026-12-17,1,1,紅茶,1,500円', RowChecker::BAD_AMOUNT],
            'amount with a fraction' => ['2026-12-17,1,1,紅茶,1,500.5', RowChecker::BAD_AMOUNT],
            'quantity of 100,000' => ['2026-12-17,1,1,紅茶,100000,500', RowChecker::LARGE_QUANTITY],
            'quantity of -100,000' => ['2026-12-17,1,1,紅茶,-100000,500', RowChecker::LARGE_QUANTITY],
            'quantity "100,000" with commas' => ['2026-12-17,1,1,紅茶,"100,000",500', RowChecker::LARGE_QUANTITY],
            'quantity of 20 digits' => ['2026-12-17,1,1,紅茶,' . str_repeat('9', 20) . ',500', RowChecker::LARGE_QUANTITY],
            'amount of 1,000,000,000' => ['2026-12-17,1,1,紅茶,1,1000000000', RowChecker::LARGE_AMOUNT],
            'amount of -1,000,000,000' => ['2026-12-17,1,1,紅茶,-1,-1000000000', RowChecker::LARGE_AMOUNT],
            'amount "1,000,000,000" with commas' => ['2026-12-17,1,1,紅茶,1,"1,000,000,000"', RowChecker::LARGE_AMOUNT],
            'amount of 20 digits' => ['2026-12-17,1,1,紅茶,1,' . str_repeat('9', 20), RowChecker::LARGE_AMOUNT],
        ];
    }

    public function testExcelFormsAreRead(): void
    {
        $row = (new RowChecker())->check('2026/1/5,0012,01,コーヒー豆 200g,2,"3,000"', self::TODAY);

        $this->assertEquals(new SaleRow('2026-01-05', '12', '1', 'コーヒー豆 200g', 2, 3000), $row);
    }

    public function testAReturnIsANegativeRow(): void
    {
        $row = (new RowChecker())->check('2026-12-17,7,1,紅茶,-1,-500', self::TODAY);

        $this->assertEquals(new SaleRow('2026-12-17', '7', '1', '紅茶', -1, -500), $row);
    }

    /** @return array<string, array{string, int, int}> */
    public static function largestRows(): array
    {
        return [
            'quantity 99,999 and amount 999,999,999' => ['2026-12-17,1,1,紅茶,99999,999999999', 99_999, 999_999_999],
            'quantity -99,999 and amount -999,999,999' => ['2026-12-17,1,1,紅茶,-99999,-999999999', -99_999, -999_999_999],
            'with commas' => ['2026-12-17,1,1,紅茶,"99,999","999,999,999"', 99_999, 999_999_999],
        ];
    }

    #[DataProvider('largestRows')]
    public function testTheLargestQuantityAndAmountAreImported(string $row, int $quantity, int $amount): void
    {
        $this->assertEquals(new SaleRow('2026-12-17', '1', '1', '紅茶', $quantity, $amount), (new RowChecker())->check($row, self::TODAY));
    }

    public function testANumberWithLettersKeepsItsZeros(): void
    {
        $row = (new RowChecker())->check('2026-12-17,T0012,1,紅茶,1,500', self::TODAY);

        $this->assertInstanceOf(SaleRow::class, $row);
        $this->assertSame('T0012', $row->receiptNumber);
    }

    public function testToday(): void
    {
        $this->assertInstanceOf(SaleRow::class, (new RowChecker())->check('2026-12-18,1,1,紅茶,1,500', self::TODAY));
    }
}
