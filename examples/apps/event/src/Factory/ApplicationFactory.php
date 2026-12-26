<?php

declare(strict_types=1);

namespace MyVendor\Event\Factory;

use DateTimeImmutable;
use DateTimeZone;
use MyVendor\Event\Entity\Application;

final readonly class ApplicationFactory
{
    public function __construct(
        private DateTimeZone $utc,
    ) {
    }

    public function factory(string $id, string $eventId, string $attendeeName, string $email, string $appliedAt): Application
    {
        return new Application($id, $eventId, $attendeeName, $email, new DateTimeImmutable($appliedAt, $this->utc));
    }
}
