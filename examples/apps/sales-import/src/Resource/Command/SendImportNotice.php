<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Resource\Command;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\SalesImport\Entity\ImportStatus;
use MyVendor\SalesImport\Notice\NoticeMailerInterface;
use MyVendor\SalesImport\Notice\NoticeWriter;
use MyVendor\SalesImport\Query\ImportLineQueryInterface;
use MyVendor\SalesImport\Query\ImportQueryInterface;

/**
 * Mails the notice of one finished import. Deferred after the response of RunImports: at most once, never resent.
 */
class SendImportNotice extends ResourceObject
{
    public function __construct(
        private readonly ImportQueryInterface $import,
        private readonly ImportLineQueryInterface $importLine,
        private readonly NoticeWriter $writer,
        private readonly NoticeMailerInterface $mailer,
    ) {
    }

    public function onPost(string $importId): static
    {
        $import = $this->import->item($importId);
        if ($import === null || $import->importStatus !== ImportStatus::Finished) {
            // Cancelled between the run and the notice: nothing to tell.
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Import not found', 'importId' => $importId];

            return $this;
        }

        $notice = $this->writer->write($import, $this->importLine->list($importId));
        $this->mailer->send($notice);
        $this->body = ['importId' => $importId, 'subject' => $notice->subject];

        return $this;
    }
}
