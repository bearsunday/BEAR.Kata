<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Service\EventTransitionInterface;

class EventClose extends ResourceObject
{
    public function __construct(
        private readonly EventCommandInterface $eventCmd,
        private readonly EventTransitionInterface $transition,
        private readonly DateTimeInterface $now,
    ) {
    }

    /** Closing again answers the same. */
    #[Alps('doCloseEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        $this->eventCmd->close($eventId, $this->now);

        return $this->transition->answer($this, $eventId, EventStatus::Closed, [EventStatus::Published], '締め切れません');
    }
}
