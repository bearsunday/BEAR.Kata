<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\ResourceObject;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;
use MyVendor\Event\Service\EventSchedule;

class EventEdit extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly EventSchedule $schedule,
        private readonly DateTimeInterface $now,
        private readonly DateTimeZone $utc,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** An argument left out keeps the value. */
    #[Alps('doUpdateEvent')]
    #[OrganizerOnly]
    #[JsonSchema(params: 'event_update.json')]
    public function onPut(
        string $eventId,
        string|null $title = null,
        string|null $startsAt = null,
        string|null $endsAt = null,
        string|null $place = null,
        int|null $capacity = null,
        string|null $description = null,
    ): static {
        $event = $this->event->item($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($this);
        }

        $starts = $startsAt === null ? $event->startsAt : (new DateTimeImmutable($startsAt))->setTimezone($this->utc);
        $ends = $endsAt === null ? $event->endsAt : (new DateTimeImmutable($endsAt))->setTimezone($this->utc);
        $problem = $this->schedule->problem($starts, $ends);
        if ($problem !== null) {
            return $this->response->badRequest($this, $problem);
        }

        if ($this->eventCmd->update($eventId, $title, $starts, $ends, $place, $description, $capacity, $this->now)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId);
        }

        return $this->notUpdated($eventId, $starts, $ends, $capacity);
    }

    /** Read again: the reason is the event as it is now. */
    private function notUpdated(string $eventId, DateTimeImmutable $starts, DateTimeImmutable $ends, int|null $capacity): static
    {
        $event = $this->event->item($eventId);

        return match (true) {
            $event === null => $this->response->eventNotFound($this),
            $event->status === EventStatus::Cancelled => $this->response->wrongState($this, $event->status->because() . '直せません'),
            $event->hasStarted($this->now) => $this->response->wrongState($this, '始まる日時を過ぎたので直せません'),
            $this->movesDates($event, $starts, $ends) => $this->response->wrongState($this, $event->status->because() . '日時は変えられません'),
            $capacity !== null && $event->taken > $capacity => $this->response->conflict($this, "定員を、今の申込の数より少なくできません（今の申込は {$event->taken} 件）"),
            // Nothing stands in the way now: the row already holds these values.
            default => $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId),
        };
    }

    private function movesDates(EventEntity $event, DateTimeImmutable $starts, DateTimeImmutable $ends): bool
    {
        return $event->status !== EventStatus::Draft && ($event->startsAt->getTimestamp() !== $starts->getTimestamp() || $event->endsAt->getTimestamp() !== $ends->getTimestamp());
    }
}
