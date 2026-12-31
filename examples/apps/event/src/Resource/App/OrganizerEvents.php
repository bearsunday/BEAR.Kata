<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Factory\EventFactory;
use MyVendor\Event\Query\EventCommandInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;
use MyVendor\Event\Service\EventTimesInterface;
use MyVendor\Event\Service\IdGeneratorInterface;
use MyVendor\Event\Service\Timestamp;
use Ray\AuraSqlModule\Pagerfanta\Page;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

#[Alps('OrganizerEventList')]
#[NoHttpCache]
class OrganizerEvents extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly EventCommandInterface $eventCmd,
        private readonly EventFactory $factory,
        private readonly EventTimesInterface $times,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly DateTimeInterface $now,
        private readonly DateTimeZone $utc,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** A page out of range is the first or the last one. */
    #[Alps('goOrganizerEventList')]
    #[OrganizerOnly]
    #[Link(rel: 'goOrganizerEventList', href: 'app://self/organizer-events{?page}')]
    #[Link(rel: 'goOrganizerEvent', href: 'app://self/organizer-event{?eventId}')]
    #[Link(rel: 'doCreateEvent', href: 'app://self/organizer-events', method: 'post')]
    #[JsonSchema(schema: 'organizerEventList.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->event->list(self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $current = $pages[$page];
        assert($current instanceof Page);
        /** @var list<array<string, mixed>> $rows */
        $rows = $current->data;
        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'events' => array_map(fn (EventEntity $event): array => [
                'eventId' => $event->eventId,
                'title' => $event->title,
                'startsAt' => $event->startsAt->format('Y-m-d\TH:i:s\Z'),
                'status' => $event->status->value,
                'started' => $event->hasStarted($this->now),
                'applicationCount' => $event->taken,
            ], $this->factory->fromRows($rows)),
        ];

        return $this;
    }

    #[Alps('doCreateEvent')]
    #[OrganizerOnly]
    #[JsonSchema(schema: 'eventRef.json', params: 'event_create.json')]
    public function onPost(string $title, string $startsAt, string $endsAt, string $place, int $capacity, string $description): static
    {
        $start = new DateTimeImmutable($startsAt)->setTimezone($this->utc);
        $end = new DateTimeImmutable($endsAt)->setTimezone($this->utc);
        $problem = $this->times->problem($start, $end);
        if ($problem !== null) {
            return $this->response->badRequest($this, $problem);
        }

        $eventId = $this->idGenerator->next();
        $this->eventCmd->add($eventId, $title, $start, $end, $place, $description, $capacity, new Timestamp($this->now));
        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/organizer-event?eventId=' . $eventId;
        $this->body = ['eventId' => $eventId];

        return $this;
    }
}
