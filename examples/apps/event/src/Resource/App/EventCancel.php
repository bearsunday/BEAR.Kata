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
class EventCancel extends ResourceObject
{
    private const string CROSSED = 'ほかの操作と重なったため、中止できませんでした。もう一度お試しください';

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doCancelEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        if ($this->eventCmd->cancel($eventId, $this->now)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId);
        }

        $event = $this->event->item($eventId);

        return match ($event?->status) {
            null => $this->response->eventNotFound($this),
            EventStatus::Cancelled => $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId),
            default => $this->response->conflict($this, $this->reason($event)),
        };
    }

    private function reason(EventEntity $event): string
    {
        $isAllowedNow = $event->status !== EventStatus::Draft && $event->status !== EventStatus::Cancelled && ! $event->hasStarted($this->now);

        return $isAllowedNow ? self::CROSSED : $event->refusal($this->now, '中止できません');
    }
}
