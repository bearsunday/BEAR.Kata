<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

/** What a genuine token names. */
final readonly class ApplicationTicket
{
    public function __construct(
        public string $applicationId,
        public string $eventId,
    ) {
    }
}
