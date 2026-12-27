<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeInterface;

interface EventTimesInterface
{
    /** @return string|null What is wrong with the times, in one sentence; null when they keep the rules */
    public function problem(DateTimeInterface $startsAt, DateTimeInterface $endsAt): string|null;
}
