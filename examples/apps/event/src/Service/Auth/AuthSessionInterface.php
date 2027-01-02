<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

interface AuthSessionInterface
{
    public function currentUser(): UserInterface;

    public function issueState(): string;

    /** A state works once. */
    public function consumeState(string $state): bool;

    public function login(Organizer $organizer): void;

    public function logout(): void;
}
