<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use DateTimeInterface;
use MyVendor\Event\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

/** Every condition of a change is in its SQL: a method that affects no row changed nothing. */
interface EventCommandInterface
{
    /** A new event is a draft with no application. */
    #[DbQuery('event_add')]
    public function add(
        string $eventId,
        string $title,
        DateTimeInterface $startsAt,
        DateTimeInterface $endsAt,
        string $place,
        string $description,
        int $capacity,
        Timestamp $createdAt,
    ): void;

    /** Before the start and not cancelled; dates only while draft; capacity never below the applications. A null argument keeps the value; $readStartsAt and $readEndsAt, unless null, are what the times must still be. */
    #[DbQuery('event_update')]
    public function update(
        string $eventId,
        string|null $title,
        DateTimeInterface|null $startsAt,
        DateTimeInterface|null $endsAt,
        string|null $place,
        string|null $description,
        int|null $capacity,
        DateTimeInterface|null $readStartsAt,
        DateTimeInterface|null $readEndsAt,
        DateTimeInterface $now,
    ): AffectedRows;

    /** Only a draft. */
    #[DbQuery('event_delete')]
    public function delete(string $eventId): AffectedRows;

    /** Only a draft that starts after $now and not after $latestStart. */
    #[DbQuery('event_publish')]
    public function publish(string $eventId, DateTimeInterface $now, DateTimeInterface $latestStart): AffectedRows;

    /** Only a published event before its start. */
    #[DbQuery('event_close')]
    public function close(string $eventId, DateTimeInterface $now): AffectedRows;

    /** Only a published or closed event before its start. */
    #[DbQuery('event_cancel')]
    public function cancel(string $eventId, DateTimeInterface $now): AffectedRows;

    /** Takes one seat of a published event before its start, if one is left. */
    #[DbQuery('event_take')]
    public function take(string $eventId, DateTimeInterface $now): AffectedRows;

    /** Gives one seat back. */
    #[DbQuery('event_release')]
    public function release(string $eventId): AffectedRows;
}
