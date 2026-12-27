<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\ResourceObject;
use MyVendor\Event\Entity\Availability;

/** The answers the app resources share: refusals with a message, and the redirect after a change. */
interface AppResponseInterface
{
    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function badRequest(ResourceObject $ro, string $message): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function eventNotFound(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function notAccepting(ResourceObject $ro, Availability $availability): ResourceObject;

    /**
     * @param T      $ro
     * @param string $reason Such as 中止したので直せません
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function wrongState(ResourceObject $ro, string $reason): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function conflict(ResourceObject $ro, string $message): ResourceObject;

    /**
     * The link is not one this app issued.
     *
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function linkInvalid(ResourceObject $ro): ResourceObject;

    /**
     * The event of the link has started.
     *
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function linkExpired(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function applicationCancelled(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function seeOther(ResourceObject $ro, string $location): ResourceObject;
}
