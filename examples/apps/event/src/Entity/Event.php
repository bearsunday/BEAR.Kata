<?php

declare(strict_types=1);

namespace MyVendor\Event\Entity;

use DateTimeImmutable;
use DateTimeInterface;

final readonly class Event
{
    /** @param int $taken How many applications hold a seat */
    public function __construct(
        public string $eventId,
        public string $title,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public string $place,
        public string $description,
        public int $capacity,
        public int $taken,
        public EventStatus $status,
    ) {
    }

    public function hasStarted(DateTimeInterface $now): bool
    {
        return $this->startsAt <= $now;
    }

    /** When several apply, the first of: cancelled, started, closed, full, open. */
    public function availability(DateTimeInterface $now): Availability
    {
        return match (true) {
            $this->status === EventStatus::Cancelled => Availability::Cancelled,
            $this->hasStarted($now) => Availability::Started,
            $this->status === EventStatus::Closed => Availability::Closed,
            $this->taken >= $this->capacity => Availability::Full,
            default => Availability::Open,
        };
    }

    /** Why an organizer cannot do something to the event as it is now, such as `直せません`. */
    public function refusal(DateTimeInterface $now, string $cannot): string
    {
        $state = match (true) {
            $this->status === EventStatus::Cancelled => '中止した',
            $this->hasStarted($now) => '始まる日時が過ぎた',
            $this->status === EventStatus::Closed => '締め切った',
            $this->status === EventStatus::Published => '受付中な',
            $this->status === EventStatus::Draft => '下書きな',
        };

        return "このイベントは、今の状態ではできません（{$state}ので{$cannot}）";
    }
}
