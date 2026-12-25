<?php

declare(strict_types=1);

namespace MyVendor\Approval\Query;

use MyVendor\Approval\Factory\MemberFactory;
use MyVendor\Approval\Service\Auth\Member;
use Ray\MediaQuery\Annotation\DbQuery;

interface UserQueryInterface
{
    #[DbQuery('user_by_provider_subject', factory: MemberFactory::class)]
    public function byProviderSubject(string $provider, string $subject): Member|null;

    /** A user not yet bound to a sign-in identity. */
    #[DbQuery('user_by_email', factory: MemberFactory::class)]
    public function byEmail(string $email): Member|null;
}
