<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use DateTimeInterface;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Event\Attribute\RateLimiter;
use MyVendor\Event\Entity\Application as ApplicationEntity;
use MyVendor\Event\Entity\Availability;
use MyVendor\Event\Entity\Event as EventEntity;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Query\ApplicationQueryInterface;
use MyVendor\Event\Query\EventQueryInterface;
use MyVendor\Event\Service\ApplicationTokenInterface;
use MyVendor\Event\Service\AppResponseInterface;
use MyVendor\Event\Service\IdGeneratorInterface;
use MyVendor\Event\Service\SeatKeeperInterface;
use Ray\AuraSqlModule\Exception\RollbackException;

use function strtolower;

class Applications extends ResourceObject
{
    private const string ALREADY_APPLIED = 'このメールアドレスでは、もう申し込まれています。申込の控えから確かめてください';

    public function __construct(
        private readonly EventQueryInterface $event,
        private readonly ApplicationQueryInterface $application,
        private readonly SeatKeeperInterface $seats,
        private readonly ApplicationTokenInterface $token,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly DateTimeInterface $now,
        private readonly AppResponseInterface $response,
    ) {
    }

    /**
     * Location is the link to the application. It is shown only here: the app sends no mail.
     *
     * An application sent again with the same idempotencyKey, because its answer never arrived, gets the same link.
     * Without the key the email is refused: knowing an address must not be enough to get its link.
     *
     * Attributes run in this order: an application with a wrong input is refused before it is counted.
     */
    #[Alps('doApplyEvent')]
    #[JsonSchema(schema: 'applicationRef.json', params: 'application_create.json')]
    #[RateLimiter(limit: 10, interval: '1 hour')]
    public function onPost(string $eventId, string $attendeeName, string $email, string|null $idempotencyKey = null): static
    {
        $event = $this->published($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($this);
        }

        $email = strtolower($email);
        $applicationId = $idempotencyKey === null
            ? $this->idGenerator->next()
            : $this->idGenerator->of("{$idempotencyKey}|{$eventId}|{$email}");
        $known = $this->application->byEventEmail($eventId, $email);
        if ($known !== null) {
            return $this->alreadyApplied($known, $applicationId, $event);
        }

        try {
            $seated = $this->seats->apply($applicationId, $eventId, $attendeeName, $email);
        } catch (RollbackException $e) {
            // The same email got in between the check above and the insert: the unique index refused this one.
            $known = $this->application->byEventEmail($eventId, $email);

            return $known === null ? throw $e : $this->alreadyApplied($known, $applicationId, $event);
        }

        if (! $seated) {
            // The same application, sent twice at once, may have taken the last seat itself.
            $known = $this->application->byEventEmail($eventId, $email);

            return $known === null ? $this->notSeated($eventId) : $this->alreadyApplied($known, $applicationId, $event);
        }

        return $this->created($applicationId, $event);
    }

    private function alreadyApplied(ApplicationEntity $known, string $applicationId, EventEntity $event): static
    {
        return $known->applicationId === $applicationId
            ? $this->created($applicationId, $event)
            : $this->response->conflict($this, self::ALREADY_APPLIED);
    }

    private function created(string $applicationId, EventEntity $event): static
    {
        $applicationToken = $this->token->issue($applicationId, $event->eventId, $event->startsAt);
        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/application?applicationToken=' . $applicationToken;
        $this->body = ['applicationToken' => $applicationToken];

        return $this;
    }

    private function published(string $eventId): EventEntity|null
    {
        $event = $this->event->item($eventId);

        return $event === null || $event->status === EventStatus::Draft ? null : $event;
    }

    /** Read again: the reason is the event as it is now, not as it was before the seat was refused. */
    private function notSeated(string $eventId): static
    {
        $event = $this->published($eventId);
        if ($event === null) {
            return $this->response->eventNotFound($this);
        }

        $availability = $event->availability($this->now);

        // Open: a seat came free after this application was refused for want of one.
        return $this->response->notAccepting($this, $availability === Availability::Open ? Availability::Full : $availability);
    }
}
