<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use DateTimeInterface;
use MyVendor\Event\Entity\Event;
use MyVendor\Event\Factory\EventFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface EventQueryInterface
{
    /** An event in any status, a draft included. */
    #[DbQuery('event_item', factory: EventFactory::class)]
    public function item(string $eventId): Event|null;

    /**
     * Published and closed events that have not started, nearest start first.
     *
     * @return list<Event>
     */
    #[DbQuery('event_list_upcoming', factory: EventFactory::class)]
    public function listUpcoming(DateTimeInterface $now): array;

    /** Every event in every status, latest start first. */
    #[DbQuery('event_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $perPage = 20): PagesInterface;
}
