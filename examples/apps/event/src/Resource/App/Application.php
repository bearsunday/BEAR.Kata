<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use MyVendor\Event\Exception\ExpiredApplicationTokenException;
use MyVendor\Event\Exception\InvalidApplicationTokenException;
use MyVendor\Event\Query\ApplicationQueryInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\ApplicationTokenInterface;
use MyVendor\Event\Service\AppResponseInterface;

#[Alps('Application')]
#[NoHttpCache]
class Application extends ResourceObject
{
    public function __construct(
        private readonly ApplicationTokenInterface $token,
        private readonly ApplicationQueryInterface $application,
        private readonly EventQueryInterface $event,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    #[Alps('goApplication')]
    #[Link(rel: 'doCancelApplication', href: 'app://self/application-cancel{?applicationToken}', method: 'delete')]
    #[Link(rel: 'goEvent', href: 'app://self/event{?eventId}')]
    #[Link(rel: 'goEventList', href: 'app://self/events')]
    #[JsonSchema(schema: 'application.json')]
    public function onGet(string $applicationToken): static
    {
        try {
            $ticket = $this->token->open($applicationToken);
        } catch (InvalidApplicationTokenException) {
            return $this->response->linkInvalid($this);
        } catch (ExpiredApplicationTokenException) {
            return $this->response->linkExpired($this);
        }

        $application = $this->application->item($ticket->applicationId);
        $event = $this->event->item($ticket->eventId);
        if ($application === null || $event === null) {
            return $this->response->applicationCancelled($this);
        }

        $this->body = [
            'applicationToken' => $applicationToken,
            'eventId' => $event->eventId,
            'title' => $event->title,
            'startsAt' => $event->startsAt->format('Y-m-d\TH:i:s\Z'),
            'endsAt' => $event->endsAt->format('Y-m-d\TH:i:s\Z'),
            'place' => $event->place,
            'availability' => $event->availability($this->now)->value,
            'attendeeName' => $application->attendeeName,
            'email' => $application->email,
            'appliedAt' => $application->appliedAt->format('Y-m-d\TH:i:s\Z'),
        ];

        return $this;
    }
}
