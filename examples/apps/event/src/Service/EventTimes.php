<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;

final readonly class EventTimes implements EventTimesInterface
{
    private const string TIMEZONE = 'Asia/Tokyo';
    private const int STEP_SECONDS = 15 * 60;

    #[Override]
    public function problem(DateTimeInterface $startsAt, DateTimeInterface $endsAt): string|null
    {
        return match (true) {
            ! $this->isOnStep($startsAt), ! $this->isOnStep($endsAt) => '日時は 15 分刻みで入れてください',
            $endsAt <= $startsAt => '終わる日時は始まる日時より後にしてください',
            $this->day($startsAt) !== $this->day($endsAt) => '終わる日時は始まる日時と同じ日にしてください',
            default => null,
        };
    }

    private function isOnStep(DateTimeInterface $at): bool
    {
        return $at->getTimestamp() % self::STEP_SECONDS === 0 && (int) $at->format('u') === 0;
    }

    private function day(DateTimeInterface $at): string
    {
        return DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
    }
}
