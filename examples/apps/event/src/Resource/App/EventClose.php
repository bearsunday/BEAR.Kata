<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[NoHttpCache]
class EventClose extends ResourceObject
{
    private const string CROSSED = 'ほかの操作と重なったため、締め切れませんでした。もう一度お試しください';

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doCloseEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        if ($this->eventCmd->close($eventId, $this->now)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId);
        }

        $event = $this->event->item($eventId);

        return match ($event?->status) {
            null => $this->response->eventNotFound($this),
            EventStatus::Closed => $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId),
            default => $this->response->conflict($this, $this->reason($event)),
        };
    }

    private function reason(EventEntity $event): string
    {
        $isAllowedNow = $event->status === EventStatus::Published && ! $event->hasStarted($this->now);

        return $isAllowedNow ? self::CROSSED : $event->refusal($this->now, '締め切れません');
    }
}
