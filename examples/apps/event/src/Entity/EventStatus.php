<?php

declare(strict_types=1);

namespace MyVendor\Event\Entity;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /** The reason part of a sentence such as 「中止したので直せません」. */
    public function because(): string
    {
        return match ($this) {
            self::Draft => 'まだ下書きなので',
            self::Published => '公開したので',
            self::Closed => '締め切ったので',
            self::Cancelled => '中止したので',
        };
    }
}
