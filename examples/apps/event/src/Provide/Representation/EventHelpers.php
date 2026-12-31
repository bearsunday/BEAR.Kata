<?php

declare(strict_types=1);

namespace MyVendor\Event\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use MyVendor\Event\Entity\Availability;
use MyVendor\Event\Entity\EventStatus;
use MyVendor\Event\Service\Auth\Organizer;
use MyVendor\Event\Service\Auth\UserInterface;
use Qiq\Helper\Html\HtmlHelpers;

/** Qiq's HTML helpers plus the words and the formats the templates share. */
final class EventHelpers extends HtmlHelpers
{
    private const string TIMEZONE = 'Asia/Tokyo';
    private const array WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
        private readonly UserInterface $user,
        private readonly DateTimeInterface $now,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function organizerName(): string|null
    {
        return $this->user instanceof Organizer ? $this->user->name : null;
    }

    public function availabilityWord(string $availability): string
    {
        return Availability::from($availability)->inWords();
    }

    /** The sentence in place of the form to apply */
    public function whyNotOpen(string $availability): string
    {
        return match (Availability::from($availability)) {
            Availability::Open => '',
            Availability::Full => '満席のため、申込を受け付けていません。席が空いたら申し込めます。',
            Availability::Closed => '申込を締め切りました。',
            Availability::Started => 'イベントが始まったため、申込を受け付けていません。',
            Availability::Cancelled => 'このイベントは中止になりました。',
        };
    }

    public function statusWord(string $status): string
    {
        return EventStatus::from($status)->inWords();
    }

    public function hasStarted(string $startsAt): bool
    {
        return new DateTimeImmutable($startsAt) <= $this->now;
    }

    /** `2027-01-16T01:00:00Z` as `2027年1月16日（土）10:00`. */
    public function japanTime(string $utc): string
    {
        $at = $this->inJapan($utc);

        return $at->format('Y年n月j日') . '（' . self::WEEKDAYS[(int) $at->format('w')] . '）' . $at->format('H:i');
    }

    /** `2027-01-16T03:30:00Z` as `12:30`: an event ends on the day it starts. */
    public function japanClock(string $utc): string
    {
        return $this->inJapan($utc)->format('H:i');
    }

    private function inJapan(string $utc): DateTimeImmutable
    {
        return new DateTimeImmutable($utc)->setTimezone(new DateTimeZone(self::TIMEZONE));
    }
}
