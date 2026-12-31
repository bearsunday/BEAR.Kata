<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use SensitiveParameter;

interface SignInInterface
{
    /** @return int|SignInRefusal The number of the member who may sign in */
    public function verify(
        int $memberId,
        #[SensitiveParameter]
        string $password,
    ): int|SignInRefusal;
}
