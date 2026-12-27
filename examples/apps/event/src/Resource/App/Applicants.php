<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Entity\Application as ApplicationEntity;
use MyVendor\Event\Query\ApplicationQueryInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\AppResponseInterface;

use function array_map;

#[Alps('ApplicantList')]
#[NoHttpCache]
class Applicants extends ResourceObject
{
    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly ApplicationQueryInterface $application,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goApplicantList')]
    #[OrganizerOnly]
    #[Link(rel: 'goApplicantCsv', href: 'app://self/applicants-csv{?eventId}')]
    #[Link(rel: 'goOrganizerEvent', href: 'app://self/organizer-event{?eventId}')]
    #[JsonSchema(schema: 'applicantList.json')]
    public function onGet(string $eventId): static
    {
        $event = $this->event->item($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($this);
        }

        $this->body = [
            'eventId' => $event->eventId,
            'title' => $event->title,
            'applicants' => array_map(static fn (ApplicationEntity $application): array => [
                'attendeeName' => $application->attendeeName,
                'email' => $application->email,
                'appliedAt' => $application->appliedAt->format('Y-m-d\TH:i:s\Z'),
            ], $this->application->list($eventId)),
        ];

        return $this;
    }
}
