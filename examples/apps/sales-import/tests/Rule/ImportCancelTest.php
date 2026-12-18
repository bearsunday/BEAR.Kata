<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use Koriym\FileUpload\ErrorFileUpload;

use const UPLOAD_ERR_INI_SIZE;

/** Story 5 and the upload: what a row cannot repeat or send. */
class ImportCancelTest extends RuleTestCase
{
    public function testCancellingTwiceEndsAtTheListBothTimes(): void
    {
        $first = $this->resource->delete('app://self/import-cancel', ['importId' => self::DECEMBER_15]);
        $second = $this->resource->delete('app://self/import-cancel', ['importId' => self::DECEMBER_15]);

        $this->assertSame([303, '/imports'], [$first->code, $first->headers['Location']]);
        $this->assertSame([303, '/imports'], [$second->code, $second->headers['Location']]);
        $this->assertSame(404, $this->resource->get('app://self/import', ['importId' => self::DECEMBER_15])->code);
    }

    public function testCancellingKeepsTheSalesOfOtherImports(): void
    {
        $november = $this->monthTotal('2026-11');

        $this->resource->delete('app://self/import-cancel', ['importId' => self::DECEMBER_15]);

        $this->assertSame($november, $this->monthTotal('2026-11'));
        $this->assertSame(64400 - 3890, $this->monthTotal('2026-12'));
    }

    public function testAFileOverTwoMegabytesIsRefused(): void
    {
        $tooLarge = new ErrorFileUpload(['name' => 'sales.csv', 'type' => 'text/csv', 'size' => 3_000_000, 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE]);

        $ro = $this->resource->post('app://self/imports', ['salesFile' => $tooLarge]);

        $this->assertSame(400, $ro->code);
        $this->assertSame('tooLarge', $ro->body['reason'] ?? null);
    }
}
