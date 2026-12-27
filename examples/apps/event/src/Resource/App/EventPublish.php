<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\ResourceObject;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Service\EventTransitionInterface;

class EventPublish extends ResourceObject
{
    private const string FARTHEST_START = '+1 year';

    public function __construct(
        private readonly EventCommandInterface $eventCmd,
        private readonly EventTransitionInterface $transition,
        private readonly DateTimeInterface $now,
    ) {
    }

    /** Publishing again answers the same. */
    #[Alps('doPublishEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        $latestStart = DateTimeImmutable::createFromInterface($this->now)->modify(self::FARTHEST_START);
        $this->eventCmd->publish($eventId, $this->now, $latestStart);

        return $this->transition->answer($this, $eventId, EventStatus::Published, [EventStatus::Draft], '公開できません');
    }
}
