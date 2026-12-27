<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Entity\Event;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventQueryInterface;
use Override;

use function in_array;

final readonly class EventTransition implements EventTransitionInterface
{
    public function __construct(
        private EventQueryInterface $event,
        private DateTimeInterface $now,
        private AppResponseInterface $response,
    ) {
    }

    /** {@inheritDoc} */
    #[Override]
    public function answer(ResourceObject $ro, string $eventId, EventStatus $to, array $from, string $cannot): ResourceObject
    {
        $event = $this->event->item($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($ro);
        }

        return $event->status === $to
            ? $this->response->seeOther($ro, '/organizer-event?eventId=' . $eventId)
            : $this->response->wrongState($ro, $this->because($event, $from) . $cannot);
    }

    /**
     * The status is the reason unless the transition starts from it; then only the start time can have refused.
     *
     * @param list<EventStatus> $from
     */
    private function because(Event $event, array $from): string
    {
        return match (true) {
            ! in_array($event->status, $from, true) => $event->status->because(),
            $event->hasStarted($this->now) => '始まる日時を過ぎたので',
            default => '始まる日時が 1 年より先なので',
        };
    }
}
