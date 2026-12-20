<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Rule;

use BEAR\Defer\DeferInterface;
use MyVendor\SalesImport\Query\ImportFileQueryInterface;

use function array_column;
use function array_map;
use function assert;
use function is_array;

/** Stories 1 to 5: the batch imports what was uploaded, counts each row once, and tells the manager. */
class RunImportsTest extends RuleTestCase
{
    public function testRunTakesTheImportStoppedHalfwayAndTheWaitingOneOldestFirst(): void
    {
        $ro = $this->runImports();

        $this->assertSame(200, $ro->code);
        assert(is_array($ro->body));
        $this->assertSame([self::RUNNING, self::WAITING], array_column($ro->body['imports'], 'importId'));
        $this->assertSame('finished', $this->import(self::RUNNING)['importStatus']);
        $this->assertSame('finished', $this->import(self::WAITING)['importStatus']);
    }

    public function testSalesOfAnImportCountOnlyAfterItFinishes(): void
    {
        $this->runImports();
        $before = $this->monthTotal('2026-12');
        $this->upload('sales-20261217-cafe.csv');
        $this->assertSame($before, $this->monthTotal('2026-12'), 'A waiting import adds nothing yet');

        $this->runImports();

        $this->assertSame(3, $this->import(self::FIRST_NEW_ID)['importedCount']);
        $this->assertSame($before + 1100 + 320 + 600, $this->monthTotal('2026-12'));
    }

    public function testOneNoticeForEachFinishedImportAfterTheResponse(): void
    {
        $this->resource->post('command://self/run-imports');
        $this->assertSame([], $this->mailer()->sent, 'Nothing is sent before the response');

        $this->injector->getInstance(DeferInterface::class)->flush();

        $this->assertCount(2, $this->mailer()->sent);
        $notice = $this->mailer()->sent[0];
        $this->assertStringContainsString('sales-20261217.csv', $notice->subject);
        $this->assertStringNotContainsString('取り込めなかった行があります', $notice->subject);
        $this->assertStringContainsString('/import?importId=' . self::RUNNING, $notice->body);
    }

    public function testARunWithNothingWaitingSendsNothing(): void
    {
        $this->runImports();
        $sent = $this->mailer()->sent;

        $ro = $this->runImports();

        assert(is_array($ro->body));
        $this->assertSame([], $ro->body['imports']);
        $this->assertSame($sent, $this->mailer()->sent);
    }

    public function testTheFileOfAFinishedImportIsDeletedAfterTheRun(): void
    {
        $files = $this->injector->getInstance(ImportFileQueryInterface::class);
        $this->assertNotNull($files->item(self::WAITING));

        $this->runImports();

        $this->assertNull($files->item(self::WAITING));
    }

    public function testTheSameFileTwiceAddsNothing(): void
    {
        $this->runImports();
        $before = $this->monthTotal('2026-12');
        $this->upload('sales-20261215.csv');
        $this->runImports();

        $import = $this->import(self::FIRST_NEW_ID);
        $this->assertSame(0, $import['importedCount']);
        $this->assertSame(6, $import['duplicateCount']);
        $this->assertSame(0, $import['failedCount']);
        $this->assertSame($before, $this->monthTotal('2026-12'));
    }

    public function testAnExcelFileWithShiftJisAndDroppedZerosIsTheSameSales(): void
    {
        $this->upload('sales-20261215-excel.csv');
        $this->runImports();

        $import = $this->import(self::FIRST_NEW_ID);
        $this->assertSame(1, $import['importedCount'], 'Only the new scone row');
        $this->assertSame(6, $import['duplicateCount'], '0001 and 1 are the same receipt; "1,200" is 1200 yen');
    }

    public function testFailedRowsAreKeptWithTheirReasonAndTheOtherRowsGoIn(): void
    {
        $this->upload('bad-rows.csv');
        $this->runImports();

        $import = $this->import(self::FIRST_NEW_ID);
        $this->assertSame(2, $import['importedCount']);
        $this->assertSame(3, $import['failedCount']);
        $this->assertSame(
            [[3, '数量が 0 です。'], [4, '列が 6 つではありません。'], [6, '同じファイルの中で、同じ明細が 2 回目に出ました。']],
            array_map(static fn (array $row): array => [$row['rowNumber'], $row['failReason']], $import['failedRows']),
        );
        $notice = $this->mailer()->sent[2];
        $this->assertStringContainsString('取り込めなかった行があります', $notice->subject);
        $this->assertStringContainsString('- 3 行目: 数量が 0 です。', $notice->body);
    }

    public function testUploadingTheFixedFileBringsInOnlyTheFixedRows(): void
    {
        $this->upload('bad-rows.csv');
        $this->runImports();
        $this->upload('fixed-rows.csv');
        $this->runImports();

        $fixed = $this->import('00000000-0000-4000-8000-000000000002');
        $this->assertSame(1, $fixed['importedCount']);
        $this->assertSame(2, $fixed['duplicateCount']);
        $this->assertSame(0, $fixed['failedCount']);
    }

    public function testAfterCancellingTheSameRowsCanBeImportedAgain(): void
    {
        $this->assertSame(303, $this->resource->delete('app://self/import-cancel', ['importId' => self::DECEMBER_15])->code);
        $this->upload('sales-20261215.csv');
        $this->runImports();

        $this->assertSame(6, $this->import(self::FIRST_NEW_ID)['importedCount']);
    }
}
