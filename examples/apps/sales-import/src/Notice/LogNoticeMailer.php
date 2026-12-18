<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Notice;

use BEAR\AppMeta\AbstractAppMeta;
use MyVendor\SalesImport\Exception\NoticeLogException;
use Override;

use function file_put_contents;
use function is_dir;
use function mkdir;
use function sprintf;

use const FILE_APPEND;
use const LOCK_EX;

/** Without MAILER_DSN (development), a notice is written to notice.log in the log directory of the context instead of being mailed. */
final readonly class LogNoticeMailer implements NoticeMailerInterface
{
    public function __construct(
        private AbstractAppMeta $appMeta,
    ) {
    }

    #[Override]
    public function send(ImportNotice $notice): void
    {
        if (! is_dir($this->appMeta->logDir)) {
            mkdir($this->appMeta->logDir, 0777, true);
        }

        $logFile = $this->appMeta->logDir . '/notice.log';
        $written = file_put_contents(
            $logFile,
            sprintf("Subject: %s\n\n%s\n", $notice->subject, $notice->body),
            FILE_APPEND | LOCK_EX,
        );
        if ($written === false) {
            throw new NoticeLogException($logFile);
        }
    }
}
