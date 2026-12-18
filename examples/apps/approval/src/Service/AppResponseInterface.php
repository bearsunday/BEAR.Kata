<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Entity\RequestStatus;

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
    public function notFound(ResourceObject $ro): ResourceObject;

    /**
     * @param T      $ro
     * @param string $cannot The refused action, e.g. 直せません
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function conflict(ResourceObject $ro, RequestStatus $status, string $cannot): ResourceObject;

    /**
     * The request was submitted again after the client read it.
     *
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function resubmitted(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function seeOther(ResourceObject $ro, string $location): ResourceObject;

    public function requestLocation(string $requestId): string;
}
