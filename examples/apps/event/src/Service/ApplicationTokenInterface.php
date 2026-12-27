<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeInterface;
use MyVendor\Event\Exception\ExpiredApplicationTokenException;
use MyVendor\Event\Exception\InvalidApplicationTokenException;

/** The token in the link to an application. Whoever holds the link may see and cancel the application. */
interface ApplicationTokenInterface
{
    /** @param DateTimeInterface $expiresAt The start of the event */
    public function issue(string $applicationId, string $eventId, DateTimeInterface $expiresAt): string;

    /**
     * @throws InvalidApplicationTokenException When this app did not issue the token.
     * @throws ExpiredApplicationTokenException When the event has started.
     */
    public function open(string $token): ApplicationTicket;
}
