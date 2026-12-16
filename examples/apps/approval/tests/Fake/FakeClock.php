<?php

declare(strict_types=1);

namespace MyVendor\Approval\Fake;

use DateTimeImmutable;
use MyVendor\Approval\Service\ClockInterface;
use Override;

final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-01-15T09:00:00.000000Z';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
