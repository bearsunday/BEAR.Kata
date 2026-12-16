<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Auth\Member;
use Ray\MediaQuery\Annotation\DbQuery;

interface UserQueryInterface
{
    #[DbQuery('user_by_subject')]
    public function bySubject(string $provider, string $subject): Member|null;

    /** A user not yet bound to a sign-in identity. */
    #[DbQuery('user_by_email')]
    public function byEmail(string $email): Member|null;
}
