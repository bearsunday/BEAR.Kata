<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

interface AuthSessionInterface
{
    public function currentUser(): UserInterface;

    /** A random value that ties the callback to this browser. */
    public function issueState(): string;

    /** Whether `$state` is the one issued. It works once. */
    public function consumeState(string $state): bool;

    public function login(Organizer $organizer): void;

    public function logout(): void;
}
