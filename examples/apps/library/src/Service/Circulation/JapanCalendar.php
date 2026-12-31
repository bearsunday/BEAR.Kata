<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;

final readonly class JapanCalendar implements JapanCalendarInterface
{
    private const string JAPAN = 'Asia/Tokyo';

    public function __construct(
        private DateTimeInterface $now,
    ) {
    }

    #[Override]
    public function today(): string
    {
        return DateTimeImmutable::createFromInterface($this->now)->setTimezone(new DateTimeZone(self::JAPAN))->format('Y-m-d');
    }

    #[Override]
    public function after(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify("{$days} days")->format('Y-m-d');
    }

    #[Override]
    public function daysBetween(string $from, string $to): int
    {
        return (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
    }
}
