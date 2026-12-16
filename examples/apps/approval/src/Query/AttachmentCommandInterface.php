<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface AttachmentCommandInterface
{
    #[DbQuery('attachment_add')]
    public function add(string $attachmentId, string $requestId, string $fileName, string $mediaType, int $size, string $content): void;
}
