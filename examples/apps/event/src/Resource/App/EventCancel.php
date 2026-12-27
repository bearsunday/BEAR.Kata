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

class EventCancel extends ResourceObject
{
    public function __construct(
        private readonly EventCommandInterface $eventCmd,
        private readonly EventTransitionInterface $transition,
        private readonly DateTimeInterface $now,
    ) {
    }

    /** Cancelling again answers the same. The applications stay. */
    #[Alps('doCancelEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        $this->eventCmd->cancel($eventId, $this->now);

        return $this->transition->answer($this, $eventId, EventStatus::Cancelled, [EventStatus::Published, EventStatus::Closed], '中止できません');
    }
}
