<?php

declare(strict_types=1);

namespace MyVendor\Event\Entity;

/** What an attendee sees. It is worked out from the event and the time, never stored. */
enum Availability: string
{
    case Open = 'open';
    case Full = 'full';
    case Closed = 'closed';
    case Started = 'started';
    case Cancelled = 'cancelled';

    public function inWords(): string
    {
        return match ($this) {
            self::Open => '受付中',
            self::Full => '満席',
            self::Closed => '締切',
            self::Started => '始まった',
            self::Cancelled => '中止',
        };
    }
}
