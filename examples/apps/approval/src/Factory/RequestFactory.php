<?php

declare(strict_types=1);

namespace MyVendor\Approval\Factory;

use MyVendor\Approval\Entity\Request;
use MyVendor\Approval\Entity\RequestStatus;

final readonly class RequestFactory
{
    public function factory(
        string $requestId,
        int $applicantId,
        string $title,
        string $body,
        int $amount,
        string $status,
        string $applicantName,
        string|null $submittedAt,
    ): Request {
        return new Request($requestId, $applicantId, $title, $body, $amount, RequestStatus::from($status), $applicantName, $submittedAt);
    }
}
