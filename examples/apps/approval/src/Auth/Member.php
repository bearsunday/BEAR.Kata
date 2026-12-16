<?php

declare(strict_types=1);

namespace MyVendor\Approval\Auth;

final readonly class Member implements UserInterface
{
    public bool $isApprover;

    /** @param bool|int $isApprover SQL gives 0 or 1. */
    public function __construct(
        public int $userId,
        public string $name,
        bool|int $isApprover,
    ) {
        $this->isApprover = (bool) $isApprover;
    }

    public function owns(int $applicantId): bool
    {
        return $this->userId === $applicantId;
    }
}
