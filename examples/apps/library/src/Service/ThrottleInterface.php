<?php

declare(strict_types=1);

namespace MyVendor\Library\Service;

interface ThrottleInterface
{
    /**
     * Counts this try, unless the current client has used up its tries.
     *
     * @param string $interval A PHP relative time, such as `1 hour`
     *
     * @return bool false when the client already tried $limit times within the interval
     */
    public function allows(string $action, int $limit, string $interval): bool;

    /** Gives the current client its tries back. */
    public function forget(string $action): void;
}
