<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[NoHttpCache]
class EventDiscard extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doDeleteEvent')]
    #[OrganizerOnly]
    public function onDelete(string $eventId): static
    {
        if ($this->eventCmd->delete($eventId)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-events');
        }

        $event = $this->event->item($eventId);

        return $event === null
            ? $this->response->eventNotFound($this)
            : $this->response->conflict($this, $event->refusal($this->now, '捨てられません'));
    }
}
