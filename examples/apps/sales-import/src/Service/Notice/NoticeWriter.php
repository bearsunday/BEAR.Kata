<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Notice;

use MyVendor\SalesImport\Entity\Import;
use MyVendor\SalesImport\Result\ImportOutcome;
use Ray\Di\Di\Named;

use function implode;
use function rtrim;
use function sprintf;

/** Writes the notice of a finished import with the words of stories.md. */
final readonly class NoticeWriter
{
    public const int FAILED_ROWS = 10;
    public const string FAILED_MARK = '取り込めなかった行があります';

    public function __construct(
        #[Named('app_url')]
        private string $appUrl,
    ) {
    }

    public function write(Import $import, ImportOutcome $outcome): ImportNotice
    {
        $hasFailed = $outcome->failedCount() > 0;
        $subject = sprintf('取り込みが終わりました: %s', $import->fileName);
        if ($hasFailed) {
            $subject = sprintf('取り込みが終わりました（%s）: %s', self::FAILED_MARK, $import->fileName);
        }

        $lines = [
            sprintf('%s の取り込みが終わりました。', $import->fileName),
            '',
            sprintf('取り込んだ行: %d', $outcome->importedCount()),
            sprintf('取り込み済みだった行: %d', $outcome->duplicateCount()),
            sprintf('取り込めなかった行: %d', $outcome->failedCount()),
        ];
        if ($hasFailed) {
            $lines[] = '';
            $lines[] = sprintf('取り込めなかった行（最初の %d 行まで）:', self::FAILED_ROWS);
            foreach ($outcome->firstFailed(self::FAILED_ROWS) as $line) {
                $lines[] = sprintf('- %d 行目: %s', $line->rowNumber, (string) $line->failReason);
                $lines[] = '  ' . (string) $line->rowText;
            }
        }

        $lines[] = '';
        $lines[] = sprintf('結果の画面: %s/import?importId=%s', rtrim($this->appUrl, '/'), $import->importId);

        return new ImportNotice($subject, implode("\n", $lines) . "\n");
    }
}
