<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Circulation;

enum LendRefusal
{
    case OnLoan;
    case HeldForOther;
    case Overdue;
    case LimitReached;

    public function inWords(): string
    {
        return match ($this) {
            self::OnLoan => 'この本は貸出中です',
            self::HeldForOther => 'この本はほかの人に取り置き中です',
            self::Overdue => 'この人は延滞している本があるので、貸せません',
            self::LimitReached => 'この人は 3 冊借りているので、貸せません',
        };
    }
}
