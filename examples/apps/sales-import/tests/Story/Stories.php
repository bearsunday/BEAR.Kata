<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use function http_build_query;

/**
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     files?: array<string, string>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    /** The second upload of sales-20261215.csv in var/fake: every row was already there */
    private const string DUPLICATE_IMPORT = '27b53810-2612-4ada-b145-a3e25e772264';

    /** The first upload of sales-20261215.csv: 6 rows, 3,890 yen */
    private const string DECEMBER_15 = 'db201ee6-3de7-4611-8448-23a0079ffebc';

    /** sales-20261216.csv: 7 rows could not be imported */
    private const string DECEMBER_16 = '6a210253-7398-4ec3-a349-f4c951571754';

    /** sales-20261216-fixed.csv: the fixed rows came in */
    private const string DECEMBER_16_FIXED = '3e0a035a-158f-4cd9-a1bc-a6fc90dd4d7e';

    /** sales-20261217.csv: being imported */
    private const string RUNNING = 'af70324f-8406-450f-9ee2-b3f9280f05a7';

    /** sales-20261217-takeout.csv: waiting */
    private const string WAITING = 'a7fd720b-0b22-4ef0-a814-2eb19faae8e3';

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            '店長がその日の売上の CSV を上げる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 200,
                'path' => '/import',
                'body' => [
                    'importId' => '00000000-0000-4000-8000-000000000001',
                    'fileName' => 'sales-20261217-cafe.csv',
                    'importStatus' => 'waiting',
                    'importedCount' => null,
                    'failedRows' => [],
                ],
                'files' => ['salesFile' => 'tests/fixtures/sales-20261217-cafe.csv'],
                'description' => '店長が取り込みの一覧から売上の CSV を上げると、取り込みの結果の画面に移り、待っている状態で受け付けられる。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が取り込みの一覧を上げたのが新しい順に見る' => [
                'uri' => 'app://self/imports',
                'code' => 200,
                'path' => '/imports',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'imports.0.fileName' => 'sales-20261217-takeout.csv',
                    'imports.0.importStatus' => 'waiting',
                    'imports.0.importedCount' => null,
                    'imports.1.fileName' => 'sales-20261217.csv',
                    'imports.1.importStatus' => 'running',
                    'imports.2.fileName' => 'sales-20261216-fixed.csv',
                    'imports.2.importStatus' => 'finished',
                    'imports.2.importedCount' => 6,
                    'imports.2.duplicateCount' => 11,
                    'imports.2.failedCount' => 0,
                ],
                'description' => 'アプリを開くと取り込みの一覧が出る。上げたのが新しい順で、待っている・取り込み中・終わったが分かり、終わったものだけに 3 つの数が出る。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が取り込みの一覧の 2 ページ目を見る' => [
                'uri' => 'app://self/imports#link=self:goImportList?page=2',
                'code' => 200,
                'path' => '/imports',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                    'imports.0.fileName' => 'sales-2026-11.csv',
                    'imports.19.fileName' => 'sales-2025-04.csv',
                ],
                'description' => '1 ページは 20 件まで。2 ページ目に、残りの古い取り込みが出る。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が同じファイルを 2 回上げても売上は二重にならない' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::DUPLICATE_IMPORT,
                'code' => 200,
                'path' => '/import',
                'body' => [
                    'fileName' => 'sales-20261215.csv',
                    'importedCount' => 0,
                    'duplicateCount' => 6,
                    'failedCount' => 0,
                    'failedRows' => [],
                ],
                'description' => '間違えて 2 回上げた sales-20261215.csv の 2 回目は、6 行とも取り込み済みだった行に数えられ、新しく入った行は無い。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が CSV でないファイルを上げると断られる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 400,
                'path' => '/imports',
                'body' => ['reason' => 'notCsv'],
                'files' => ['salesFile' => 'tests/fixtures/sales.txt'],
                'description' => '拡張子が csv でないファイルは受け付けない。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が空のファイルを上げると断られる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 400,
                'path' => '/imports',
                'body' => ['reason' => 'empty'],
                'files' => ['salesFile' => 'tests/fixtures/empty.csv'],
                'description' => '中身の無いファイルは受け付けない。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が見出しの違うファイルを上げると断られる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 400,
                'path' => '/imports',
                'body' => ['reason' => 'badHeader'],
                'files' => ['salesFile' => 'tests/fixtures/bad-header.csv'],
                'description' => '1 行目の見出しが「売上日,レシート番号,明細番号,商品名,数量,金額」でないファイルは受け付けない。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が 1 万行を超えるファイルを上げると断られる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 400,
                'path' => '/imports',
                'body' => ['reason' => 'tooLarge'],
                'files' => ['salesFile' => TooManyRowsCsv::PATH],
                'description' => '明細が 1 万行を超えるファイルは受け付けず、分けて上げるように言う。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
            '店長が月ごとの売上の合計を新しい月から見る' => [
                'uri' => 'app://self/imports#link=self:goMonthList',
                'code' => 200,
                'path' => '/months',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'months.0.month' => '2026-12',
                    'months.0.monthTotal' => 64400,
                    'months.1.month' => '2026-11',
                    'months.1.monthTotal' => 112860,
                    'months.19.month' => '2025-05',
                ],
                'description' => '取り込みの一覧から月の一覧を開くと、売上のある月が新しい順に、月ごとの合計とともに 20 か月まで出る。',
                'flow' => 'flow-manager-plan-purchases',
            ],
            '店長が月の一覧の 2 ページ目を見る' => [
                'uri' => 'app://self/months#link=self:goMonthList?page=2',
                'code' => 200,
                'path' => '/months',
                'body' => ['page' => 2, 'lastPage' => 2, 'months.0.month' => '2025-04'],
                'description' => '21 か月目からは 2 ページ目に出る。',
                'flow' => 'flow-manager-plan-purchases',
            ],
            '店長が月を開いて商品ごとの売上を金額の多い順に見る' => [
                'uri' => 'app://self/months#link=self:goMonth?' . http_build_query(['month' => '2026-11']),
                'code' => 200,
                'path' => '/month',
                'body' => [
                    'month' => '2026-11',
                    'monthTotal' => 112860,
                    'products.0.productName' => 'ブレンドコーヒー',
                    'products.0.quantity' => 41,
                    'products.0.amount' => 22550,
                    'products.1.productName' => 'カフェラテ',
                    'products.11.productName' => 'スコーン',
                ],
                'description' => '2026-11 を開くと、12 の商品の数量と金額が金額の多い順に出て、返品を引いた月の合計が出る。',
                'flow' => 'flow-manager-plan-purchases',
            ],
            '店長が売上の無い月を開くと見つからない' => [
                'uri' => 'app://self/months#link=self:goMonth?' . http_build_query(['month' => '2024-01']),
                'code' => 404,
                'path' => '/month',
                'body' => ['month' => '2024-01'],
                'description' => '売上が 1 行も無い月を開くと、その月の売上は見つからないと出る。',
                'flow' => 'flow-manager-plan-purchases',
            ],
            '店長が取り込めなかった行とその理由を見る' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::DECEMBER_16,
                'code' => 200,
                'path' => '/import',
                'body' => [
                    'fileName' => 'sales-20261216.csv',
                    'importedCount' => 11,
                    'duplicateCount' => 0,
                    'failedCount' => 7,
                    'failedRows.0.rowNumber' => 3,
                    'failedRows.0.rowText' => '2026-12-16,0001,2,ベーグル,0,0',
                    'failedRows.0.failReason' => '数量が 0 です。',
                    'failedRows.1.failReason' => '同じファイルの中で、同じ明細が 2 回目に出ました。',
                    'failedRows.3.failReason' => '売上日が今日より先です。',
                    'failedRows.6.rowNumber' => 15,
                    'failedRows.6.failReason' => '列が 6 つではありません。',
                ],
                'description' => 'sales-20261216.csv の結果を開くと、取り込めなかった 7 行が、何行目・その行の中身・理由とともに行の順に出る。ほかの 11 行は取り込まれている。',
                'flow' => 'flow-manager-fix-failed-rows',
            ],
            '店長が直したファイルをまるごと上げ直すと直した行だけが入る' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::DECEMBER_16_FIXED,
                'code' => 200,
                'path' => '/import',
                'body' => [
                    'fileName' => 'sales-20261216-fixed.csv',
                    'importedCount' => 6,
                    'duplicateCount' => 11,
                    'failedCount' => 0,
                ],
                'description' => 'Excel で直して上げ直した sales-20261216-fixed.csv は、直した 6 行だけが取り込まれ、前の 0 が消えた番号の行も含めて残りの 11 行は取り込み済みに数えられる。',
                'flow' => 'flow-manager-fix-failed-rows',
            ],
            '店長がお知らせのリンクから取り込みの結果を開く' => [
                'uri' => 'app://self/import?importId=' . self::DECEMBER_16_FIXED,
                'code' => 200,
                'path' => '/import',
                'body' => ['fileName' => 'sales-20261216-fixed.csv', 'importStatus' => 'finished', 'importedCount' => 6],
                'description' => 'お知らせのメールに書いてあるリンクを開くと、その取り込みの結果の画面が出る。',
                'flow' => 'flow-manager-know-import-done',
            ],
            '店長が間違えて上げた取り込みを取り消す' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::DECEMBER_15 . ',self:doCancelImport,self:goMonthList',
                'code' => 200,
                'path' => '/months',
                'body' => ['months.0.month' => '2026-12', 'months.0.monthTotal' => 60510],
                'description' => 'sales-20261215.csv の取り込みを取り消すと取り込みの一覧に戻り、12 月の売上から、その取り込みで入った 3,890 円が引かれる。',
                'flow' => 'flow-manager-undo-wrong-import',
            ],
            '店長が取り消した取り込みを開くと見つからない' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::DECEMBER_15 . ',self:doCancelImport,self:goImport?importId=' . self::DECEMBER_15,
                'code' => 404,
                'path' => '/import',
                'body' => ['importId' => self::DECEMBER_15],
                'description' => '取り消した取り込みは一覧から消え、開こうとすると見つからないと出る。',
                'flow' => 'flow-manager-undo-wrong-import',
            ],
        ];
    }

    /**
     * Stories that follow links the pages do not show.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            '店長が待っている取り込みは取り消せない' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::WAITING . ',self:doCancelImport',
                'code' => 409,
                'path' => '/import-cancel',
                'body' => ['importStatus' => 'waiting'],
                'description' => 'まだ取り込んでいない取り込みは取り消せない。画面には取り消しのボタンが出ない。',
                'flow' => 'flow-manager-undo-wrong-import',
            ],
            '店長が取り込み中の取り込みは取り消せない' => [
                'uri' => 'app://self/imports#link=self:goImport?importId=' . self::RUNNING . ',self:doCancelImport',
                'code' => 409,
                'path' => '/import-cancel',
                'body' => ['importStatus' => 'running'],
                'description' => '取り込み中の取り込みは取り消せない。画面には取り消しのボタンが出ない。',
                'flow' => 'flow-manager-undo-wrong-import',
            ],
            '店長がファイルを選ばずに上げると断られる' => [
                'uri' => 'app://self/imports#link=self:doUploadSales',
                'code' => 400,
                'path' => '/imports',
                'body' => ['reason' => 'noFile'],
                'description' => 'ファイルを選ばずに上げると、ファイルが選ばれていないと出る。画面のフォームはファイルを選ばないと送れない。',
                'flow' => 'flow-manager-import-daily-sales',
            ],
        ];
    }
}
