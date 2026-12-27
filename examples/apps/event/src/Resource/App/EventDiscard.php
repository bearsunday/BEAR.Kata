<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

class EventDiscard extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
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
            : $this->response->wrongState($this, $event->status->because() . '捨てられません');
    }
}
