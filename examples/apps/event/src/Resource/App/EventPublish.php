<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[NoHttpCache]
class EventPublish extends ResourceObject
{
    private const string LATEST_START = '+1 year';
    private const string TOO_FAR = 'このイベントは、今の状態ではできません（始まる日時が 1 年より先なので公開できません）';
    private const string CROSSED = 'ほかの操作と重なったため、公開できませんでした。もう一度お試しください';

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('doPublishEvent')]
    #[OrganizerOnly]
    public function onPut(string $eventId): static
    {
        $latestStart = DateTimeImmutable::createFromInterface($this->now)->modify(self::LATEST_START);
        if ($this->eventCmd->publish($eventId, $this->now, $latestStart)->isAffected()) {
            return $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId);
        }

        $event = $this->event->item($eventId);

        return match ($event?->status) {
            null => $this->response->eventNotFound($this),
            EventStatus::Published => $this->response->seeOther($this, '/organizer-event?eventId=' . $eventId),
            default => $this->response->conflict($this, $this->reason($event, $latestStart)),
        };
    }

    private function reason(EventEntity $event, DateTimeInterface $latestStart): string
    {
        return match (true) {
            $event->status !== EventStatus::Draft, $event->hasStarted($this->now) => $event->refusal($this->now, '公開できません'),
            $event->startsAt > $latestStart => self::TOO_FAR,
            default => self::CROSSED,
        };
    }
}
