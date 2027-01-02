<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

/** Keeps the seats and the applications of an event in step: both change, or neither does. */
interface SeatKeeperInterface
{
    /** @return bool false when the event accepts no application; nothing was written then */
    public function apply(string $applicationId, string $eventId, string $attendeeName, string $email, string|null $idempotencyKey): bool;

    /** Deletes the application and frees its seat. An application that is already gone frees none. */
    public function cancel(string $applicationId, string $eventId): void;
}
