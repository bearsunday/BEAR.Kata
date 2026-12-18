<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Fake;

use DateTimeImmutable;
use MyVendor\SalesImport\Service\ClockInterface;
use Override;

/** The "today" of var/fake: 2026-12-18 10:00 in Japan. */
final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-12-18T01:00:00Z';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
