<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service;

use DateTimeImmutable;

interface ClockInterface
{
    /** @return DateTimeImmutable The current time in UTC */
    public function now(): DateTimeImmutable;
}
