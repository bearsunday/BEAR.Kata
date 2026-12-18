<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service\Notice;

interface NoticeMailerInterface
{
    /** Sends one notice to the manager. Throws when it cannot be sent. */
    public function send(ImportNotice $notice): void;
}
