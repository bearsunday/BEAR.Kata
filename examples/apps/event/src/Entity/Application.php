<?php

declare(strict_types=1);

namespace MyVendor\Event\Entity;

use DateTimeImmutable;

final readonly class Application
{
    public function __construct(
        public string $applicationId,
        public string $eventId,
        public string $attendeeName,
        public string $email,
        public DateTimeImmutable $appliedAt,
    ) {
    }
}
