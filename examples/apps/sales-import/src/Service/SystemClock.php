<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Service;

use DateTimeImmutable;
use DateTimeZone;
use Override;

final class SystemClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
