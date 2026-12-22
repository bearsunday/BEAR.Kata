<?php

declare(strict_types=1);

namespace BEAR\Kata\Service;

use DateTimeInterface;
use PHPUnit\Framework\TestCase;

final class UtcDateTimeTest extends TestCase
{
    private UtcDateTime $utcDateTime;

    protected function setUp(): void
    {
        $this->utcDateTime = new UtcDateTime();
    }

    public function testNullOrEmptyIsNull(): void
    {
        $this->assertNull($this->utcDateTime->fromRfc3339(null));
        $this->assertNull($this->utcDateTime->fromRfc3339(''));
    }

    public function testKeepsZuluTimestamp(): void
    {
        $this->assertSame(
            '2026-06-01T04:43:50+00:00',
            $this->utcDateTime->fromRfc3339('2026-06-01T04:43:50Z')?->format(DateTimeInterface::RFC3339),
        );
    }

    public function testConvertsOffsetToUtc(): void
    {
        $this->assertSame(
            '2026-06-01T04:43:50+00:00',
            $this->utcDateTime->fromRfc3339('2026-06-01T13:43:50+09:00')?->format(DateTimeInterface::RFC3339),
        );
    }
}
