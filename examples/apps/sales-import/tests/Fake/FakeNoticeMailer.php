<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use MyVendor\SalesImport\Notice\ImportNotice;
use MyVendor\SalesImport\Notice\NoticeMailerInterface;
use Override;

/** Keeps the notices instead of mailing them, so a test can read what was sent. */
final class FakeNoticeMailer implements NoticeMailerInterface
{
    /** @var list<ImportNotice> */
    public array $sent = [];

    #[Override]
    public function send(ImportNotice $notice): void
    {
        $this->sent[] = $notice;
    }
}
