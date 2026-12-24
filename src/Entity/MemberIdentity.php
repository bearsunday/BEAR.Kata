<?php

declare(strict_types=1);

namespace BEAR\Kata\Entity;

final readonly class MemberIdentity
{
    public function __construct(
        public string $provider,
        public string $subject,
        public string $memberId,
    ) {
    }
}
