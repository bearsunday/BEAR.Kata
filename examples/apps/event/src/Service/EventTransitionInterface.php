<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\ResourceObject;
use MyVendor\Event\Entity\EventStatus;

/** The answer to publish, close and cancel, once their SQL has run. */
interface EventTransitionInterface
{
    /**
     * 303 to the event when it is in $to, whoever moved it there and however often; otherwise 404, or 409 with the reason.
     *
     * @param T                 $ro
     * @param list<EventStatus> $from   The statuses the transition starts from
     * @param string            $cannot The refused action, such as 公開できません
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function answer(ResourceObject $ro, string $eventId, EventStatus $to, array $from, string $cannot): ResourceObject;
}
