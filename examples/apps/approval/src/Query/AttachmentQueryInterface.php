<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Entity\Attachment;
use MyVendor\Approval\Entity\StoredAttachment;
use Ray\MediaQuery\Annotation\DbQuery;

interface AttachmentQueryInterface
{
    /** @return list<Attachment> */
    #[DbQuery('attachment_list')]
    public function list(string $requestId): array;

    #[DbQuery('attachment_item')]
    public function item(string $attachmentId): StoredAttachment|null;
}
