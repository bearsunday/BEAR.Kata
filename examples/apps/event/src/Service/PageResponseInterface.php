<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use BEAR\Resource\ResourceObject;

/** How a page passes on the answer of the app resource it asked. */
interface PageResponseInterface
{
    /**
     * The code and the body as they are; a new resource (201) becomes a redirect to it.
     *
     * @param T $page
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function relay(ResourceObject $page, ResourceObject $app): ResourceObject;

    /**
     * @param T $page
     *
     * @return T
     *
     * @template T of ResourceObject
     */
    public function seeOther(ResourceObject $page, string $location): ResourceObject;
}
