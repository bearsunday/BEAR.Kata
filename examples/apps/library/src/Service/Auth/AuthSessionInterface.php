<?php

declare(strict_types=1);

namespace MyVendor\Library\Service\Auth;

/** Who is signed in to the pages. Only the number is kept: the name and the role are read on every request. */
interface AuthSessionInterface
{
    public function memberId(): int|null;

    public function login(int $memberId): void;

    public function logout(): void;
}
