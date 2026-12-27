<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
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
use MyVendor\Event\Service\EventTimesInterface;

#[NoHttpCache]
class EventEdit extends ResourceObject
{
    private const string DATES_ARE_FIXED = '公開したあとは、日時を変えられません。中止して新しく作ってください';
    private const string CROSSED = 'ほかの操作と重なったため、直せませんでした。もう一度お試しください';

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly EventTimesInterface $times,
        private readonly DateTimeInterface $now,
        private readonly DateTimeZone $utc,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A null argument keeps the value. */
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

        $newStart = $startsAt === null ? null : new DateTimeImmutable($startsAt)->setTimezone($this->utc);
        $newEnd = $endsAt === null ? null : new DateTimeImmutable($endsAt)->setTimezone($this->utc);
        $problem = $this->times->problem($newStart ?? $event->startsAt, $newEnd ?? $event->endsAt);
        if ($problem !== null) {
            return $this->response->badRequest($this, $problem);
        }

        // One new time was checked against the other as read, which must still be so when it is written.
        $readStart = $newStart === null && $newEnd !== null ? $event->startsAt : null;
        $readEnd = $newEnd === null && $newStart !== null ? $event->endsAt : null;
        if ($this->eventCmd->update($eventId, $title, $newStart, $newEnd, $place, $description, $capacity, $readStart, $readEnd, $this->now)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId);
        }

        $current = $this->event->item($eventId);
        if ($current === null) {
            return $this->response->eventNotFound($this);
        }

        $asked = new EventEntity(
            $eventId,
            $title ?? $current->title,
            $newStart ?? $current->startsAt,
            $newEnd ?? $current->endsAt,
            $place ?? $current->place,
            $description ?? $current->description,
            $capacity ?? $current->capacity,
            $current->taken,
            $current->status,
        );
        $reason = $this->reason($current, $asked->startsAt, $asked->endsAt, $asked->capacity);

        // phpcs:ignore SlevomatCodingStandard.Operators.DisallowEqualOperators -- MySQL counts no row when every value is the same as before
        return $reason === null && $asked == $current
            ? $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId)
            : $this->response->conflict($this, $reason ?? self::CROSSED);
    }

    private function reason(EventEntity $event, DateTimeInterface $startsAt, DateTimeInterface $endsAt, int $capacity): string|null
    {
        return match (true) {
            $event->status === EventStatus::Cancelled, $event->hasStarted($this->now) => $event->refusal($this->now, '直せません'),
            // phpcs:ignore SlevomatCodingStandard.Operators.DisallowEqualOperators -- the same moment, not the same object
            $event->status !== EventStatus::Draft && ($event->startsAt != $startsAt || $event->endsAt != $endsAt) => self::DATES_ARE_FIXED,
            $event->taken > $capacity => "定員を、今の申込の数より少なくできません（今の申込は {$event->taken} 件）",
            default => null,
        };
    }
}
