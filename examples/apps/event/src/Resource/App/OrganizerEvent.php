<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[Alps('OrganizerEvent')]
#[NoHttpCache]
class OrganizerEvent extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** Which of the links lead anywhere depends on `status` and `started`. */
    #[Alps('goOrganizerEvent')]
    #[OrganizerOnly]
    #[Link(rel: 'doUpdateEvent', href: 'app://self/event-edit{?eventId}', method: 'put')]
    #[Link(rel: 'doDeleteEvent', href: 'app://self/event-discard{?eventId}', method: 'delete')]
    #[Link(rel: 'doPublishEvent', href: 'app://self/event-publish{?eventId}', method: 'put')]
    #[Link(rel: 'doCloseEvent', href: 'app://self/event-close{?eventId}', method: 'put')]
    #[Link(rel: 'doCancelEvent', href: 'app://self/event-cancel{?eventId}', method: 'put')]
    #[Link(rel: 'goApplicantList', href: 'app://self/applicants{?eventId}')]
    #[Link(rel: 'goOrganizerEventList', href: 'app://self/organizer-events')]
    #[JsonSchema(schema: 'organizerEvent.json')]
    public function onGet(string $eventId): static
    {
        $event = $this->event->item($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($this);
        }

        $this->body = [
            'eventId' => $event->eventId,
            'title' => $event->title,
            'startsAt' => $event->startsAt->format('Y-m-d\TH:i:s\Z'),
            'endsAt' => $event->endsAt->format('Y-m-d\TH:i:s\Z'),
            'place' => $event->place,
            'description' => $event->description,
            'capacity' => $event->capacity,
            'remainingSeats' => $event->capacity - $event->taken,
            'status' => $event->status->value,
            'started' => $event->hasStarted($this->now),
            'applicationCount' => $event->taken,
        ];

        return $this;
    }
}
