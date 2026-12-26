<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\App;

use BEAR\ApiDoc\Annotation\Alps;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Exception\ExpiredApplicationTokenException;
use MyVendor\Event\Exception\InvalidApplicationTokenException;
use MyVendor\Event\Service\ApplicationTokenInterface;
use MyVendor\Event\Service\AppResponseInterface;
use MyVendor\Event\Service\SeatKeeperInterface;

class ApplicationCancel extends ResourceObject
{
    public function __construct(
        private readonly ApplicationTokenInterface $token,
        private readonly SeatKeeperInterface $seats,
        private readonly AppResponseInterface $response,
    ) {
    }

    /** Cancelling again answers the same and frees no second seat. */
    #[Alps('doCancelApplication')]
    public function onDelete(string $applicationToken): static
    {
        try {
            $ticket = $this->token->open($applicationToken);
        } catch (InvalidApplicationTokenException) {
            return $this->response->linkInvalid($this);
        } catch (ExpiredApplicationTokenException) {
            return $this->response->linkExpired($this);
        }

        $this->seats->cancel($ticket->applicationId, $ticket->eventId);

        return $this->response->seeOther($this, '/event?eventId=' . $ticket->eventId);
    }
}
