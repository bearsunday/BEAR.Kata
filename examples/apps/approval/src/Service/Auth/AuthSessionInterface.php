<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service\Auth;

interface AuthSessionInterface
{
    public function currentUser(): UserInterface;

    public function issueState(): string;

    public function consumeState(string $state): bool;

    public function login(Member $member): void;

    public function logout(): void;
}
