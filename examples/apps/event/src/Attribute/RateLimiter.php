<?php

declare(strict_types=1);

namespace MyVendor\Event\Attribute;

use Attribute;

/** How many times the same address may call the method within the interval. */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RateLimiter
{
    /** @param string $interval A PHP relative time, such as `1 hour` */
    public function __construct(
        public int $limit,
        public string $interval,
    ) {
    }
}
