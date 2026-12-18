<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

final readonly class Member implements UserInterface
{
    public function __construct(
        public int $userId,
        public string $name,
        public bool $isApprover,
    ) {
    }

    public function owns(int $applicantId): bool
    {
        return $this->userId === $applicantId;
    }
}
