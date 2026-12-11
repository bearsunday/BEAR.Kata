<?php

declare(strict_types=1);

namespace MyVendor\Todo\Fake;

use DateTimeImmutable;
use MyVendor\Todo\Service\ClockInterface;
use Override;

final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-01-15T09:00:00Z';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
