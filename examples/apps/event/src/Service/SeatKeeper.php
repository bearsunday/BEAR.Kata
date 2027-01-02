<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeInterface;
use MyVendor\Event\Query\ApplicationCommandInterface;
use MyVendor\Event\Query\EventCommandInterface;
use Override;
use Ray\AuraSqlModule\Annotation\Transactional;

/** Not final: #[Transactional] is woven into a subclass. */
class SeatKeeper implements SeatKeeperInterface
{
    public function __construct(
        private readonly EventCommandInterface $eventCmd,
        private readonly ApplicationCommandInterface $applicationCmd,
        private readonly DateTimeInterface $now,
    ) {
    }

    #[Override]
    #[Transactional]
    public function apply(string $applicationId, string $eventId, string $attendeeName, string $email, string|null $idempotencyKey): bool
    {
        if (! $this->eventCmd->take($eventId, $this->now)->isAffected()) {
            return false;
        }

        $this->applicationCmd->add($applicationId, $eventId, $attendeeName, $email, new Timestamp($this->now), $idempotencyKey);

        return true;
    }

    #[Override]
    #[Transactional]
    public function cancel(string $applicationId, string $eventId): void
    {
        if (! $this->applicationCmd->delete($applicationId)->isAffected()) {
            return;
        }

        $this->eventCmd->release($eventId);
    }
}
