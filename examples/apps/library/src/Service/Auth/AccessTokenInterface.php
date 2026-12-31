<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

use MyVendor\Library\Entity\Member;

/** The Bearer token of the API. */
interface AccessTokenInterface
{
    /** @return array{token: string, expiresAt: string} The token is shown only here */
    public function issue(int $memberId): array;

    /** Ends the token this request came with. */
    public function revoke(): void;

    /** The member whose token this request came with. */
    public function member(): Member|null;
}
