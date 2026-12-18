<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use MyVendor\SalesImport\Service\Notice\ImportNotice;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use Override;

/** Keeps the notices in $sent, so a test can read what was sent. */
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
