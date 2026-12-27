<?php

declare(strict_types=1);

namespace MyVendor\Event\Service;

use DateTimeImmutable;
use DateTimeZone;

/** The rules on when an event starts and ends. */
final readonly class EventSchedule
{
    private const string JAPAN = 'Asia/Tokyo';
    private const int STEP_SECONDS = 15 * 60;

    /** @return string|null The rule the times break, as a sentence for the organizer */
    public function problem(DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): string|null
    {
        $japan = new DateTimeZone(self::JAPAN);

        return match (true) {
            ! $this->isOnStep($startsAt), ! $this->isOnStep($endsAt) => '日時は 15 分刻みで入れてください',
            $endsAt <= $startsAt => '終わる日時は始まる日時より後にしてください',
            $startsAt->setTimezone($japan)->format('Y-m-d') !== $endsAt->setTimezone($japan)->format('Y-m-d') => '終わる日時は始まる日時と同じ日にしてください',
            default => null,
        };
    }

    private function isOnStep(DateTimeImmutable $at): bool
    {
        return $at->getTimestamp() % self::STEP_SECONDS === 0 && $at->format('u') === '000000';
    }
}
