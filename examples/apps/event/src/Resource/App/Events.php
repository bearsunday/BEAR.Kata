<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Query\EventQueryInterface;

use function array_map;

#[Alps('EventList')]
class Events extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly DateTimeInterface $now,
    ) {
    }

    #[Alps('goEventList')]
    #[Link(rel: 'goEvent', href: 'app://self/event{?eventId}')]
    #[JsonSchema(schema: 'eventList.json')]
    public function onGet(): static
    {
        $this->body = [
            'events' => array_map(fn (EventEntity $event): array => [
                'eventId' => $event->eventId,
                'title' => $event->title,
                'startsAt' => $event->startsAt->format('Y-m-d\TH:i:s\Z'),
                'place' => $event->place,
                'availability' => $event->availability($this->now)->value,
            ], $this->event->listUpcoming($this->now)),
        ];

        return $this;
    }
}
