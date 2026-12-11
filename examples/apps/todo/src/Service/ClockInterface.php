<?php

declare(strict_types=1);

namespace MyVendor\Todo\Service;

use DateTimeImmutable;

interface ClockInterface
{
    /** @return DateTimeImmutable The current time in UTC */
    public function now(): DateTimeImmutable;
}
