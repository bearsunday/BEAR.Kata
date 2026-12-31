<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

enum Availability: string
{
    case Available = 'available';
    case OnLoan = 'onLoan';
    case Held = 'held';

    /** A book on the shelf that someone waits for is held for the first of them. */
    public static function of(bool $isOnLoan, int $waitingCount): self
    {
        return match (true) {
            $isOnLoan => self::OnLoan,
            $waitingCount > 0 => self::Held,
            default => self::Available,
        };
    }
}
