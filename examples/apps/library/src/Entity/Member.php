<?php

declare(strict_types=1);

namespace MyVendor\Library\Entity;

use SensitiveParameter;

/** A row of `members`. The password hash is for signing in only. */
final readonly class Member
{
    public function __construct(
        public int $memberId,
        public string $name,
        public bool $isStaff,
        #[SensitiveParameter]
        public string $passwordHash,
    ) {
    }
}
