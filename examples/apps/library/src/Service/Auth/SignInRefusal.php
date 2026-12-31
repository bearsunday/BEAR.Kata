<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

enum SignInRefusal
{
    case Wrong;
    case TooMany;

    public function inWords(): string
    {
        return match ($this) {
            self::Wrong => '利用者番号かパスワードが違います',
            self::TooMany => 'ログインの失敗が続いたため、しばらく受け付けません。時間をおいてからやり直してください',
        };
    }
}
