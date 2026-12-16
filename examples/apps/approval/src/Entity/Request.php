<?php

declare(strict_types=1);

namespace MyVendor\Approval\Entity;

final readonly class Request
{
    public function __construct(
        public string $requestId,
        public int $applicantId,
        public string $title,
        public string $body,
        public int $amount,
        public RequestStatus $status,
        public string $applicantName,
        public string|null $submittedAt,
    ) {
    }
}
