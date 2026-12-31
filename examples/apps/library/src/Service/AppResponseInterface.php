<?php

declare(strict_types=1);

namespace MyVendor\Library\Service;

use BEAR\Resource\ResourceObject;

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
    public function bookNotFound(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function memberNotFound(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function loanNotFound(ResourceObject $ro): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function conflict(ResourceObject $ro, string $message): ResourceObject;

    /**
     * @param T $ro
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function seeOther(ResourceObject $ro, string $location): ResourceObject;
}
