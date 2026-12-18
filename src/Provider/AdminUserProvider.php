<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Exception\UnauthenticatedException;
use BEAR\Kata\Service\Auth\AdminUserInterface;
use BEAR\Kata\Service\Auth\UserInterface;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<AdminUserInterface> */
final readonly class AdminUserProvider implements ProviderInterface
{
    public function __construct(
        private UserInterface $user,
    ) {
    }

    public function get(): AdminUserInterface
    {
        if (! $this->user instanceof AdminUserInterface) {
            throw new UnauthenticatedException();
        }

        return $this->user;
    }
}
