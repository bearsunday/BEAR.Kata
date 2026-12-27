<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[Alps('Event')]
class Event extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A draft is not found, as if it did not exist. */
    #[Alps('goEvent')]
    #[Link(rel: 'doApplyEvent', href: 'app://self/applications{?eventId}', method: 'post')]
    #[Link(rel: 'goEventList', href: 'app://self/events')]
    #[JsonSchema(schema: 'event.json')]
    public function onGet(string $eventId): static
    {
        $event = $this->event->item($eventId);
        if ($event === null || $event->status === EventStatus::Draft) {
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
            'availability' => $event->availability($this->now)->value,
        ];

        return $this;
    }
}
