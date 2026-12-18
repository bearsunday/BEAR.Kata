<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use MyVendor\SalesImport\Service\Notice\ImportNotice;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use Override;
use RuntimeException;

/** A mail server that refuses the first notice; it records every notice it was asked to send. */
final class ThrowingNoticeMailer implements NoticeMailerInterface
{
    /** @var list<ImportNotice> */
    public array $tried = [];

    #[Override]
    public function send(ImportNotice $notice): void
    {
        $this->tried[] = $notice;
        if (count($this->tried) === 1) {
            throw new RuntimeException('The mail server refused the notice');
        }
    }
}
