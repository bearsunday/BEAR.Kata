<?php

declare(strict_types=1);

namespace MyVendor\Approval\Entity;

final readonly class StoredAttachment
{
    public function __construct(
        public string $attachmentId,
        public string $requestId,
        public string $fileName,
        public string $mediaType,
        public string $content,
    ) {
    }
}
