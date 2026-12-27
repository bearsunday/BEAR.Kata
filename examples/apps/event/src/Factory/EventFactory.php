<?php

declare(strict_types=1);

namespace MyVendor\Event\Factory;

use DateTimeImmutable;
use DateTimeZone;
use MyVendor\Event\Entity\Event;
use MyVendor\Event\Entity\EventStatus;

use function array_map;

final readonly class EventFactory
{
    public function __construct(
        private DateTimeZone $utc,
    ) {
    }

    public function factory(
        string $id,
        string $title,
        string $startsAt,
        string $endsAt,
        string $place,
        string $description,
        int $capacity,
        int $taken,
        string $status,
    ): Event {
        return new Event(
            $id,
            $title,
            new DateTimeImmutable($startsAt, $this->utc),
            new DateTimeImmutable($endsAt, $this->utc),
            $place,
            $description,
            $capacity,
            $taken,
            EventStatus::from($status),
        );
    }

    /**
     * A page of `event_list` is rows, not entities.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Event>
     */
    public function fromRows(array $rows): array
    {
        return array_map(fn (array $row): Event => $this->factory(
            (string) $row['id'],
            (string) $row['title'],
            (string) $row['starts_at'],
            (string) $row['ends_at'],
            (string) $row['place'],
            (string) $row['description'],
            (int) $row['capacity'],
            (int) $row['taken'],
            (string) $row['status'],
        ), $rows);
    }
}
