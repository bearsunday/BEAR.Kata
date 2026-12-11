<?php

declare(strict_types=1);

namespace MyVendor\Todo\Service;

interface ClockInterface
{
    /** @return string RFC 3339 in UTC, e.g. 2026-01-15T09:00:00Z */
    public function now(): string;
}
