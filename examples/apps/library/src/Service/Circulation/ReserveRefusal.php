<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

enum ReserveRefusal
{
    case Available;
    case OwnLoan;

    public function inWords(): string
    {
        return match ($this) {
            self::Available => 'この本は今借りられるので、予約は要りません',
            self::OwnLoan => 'この本はあなたが借りています',
        };
    }
}
