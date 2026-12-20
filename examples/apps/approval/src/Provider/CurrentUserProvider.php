<?php

declare(strict_types=1);

namespace MyVendor\Approval\Provider;

use MyVendor\Approval\Service\Auth\AuthSessionInterface;
use MyVendor\Approval\Service\Auth\UserInterface;
use Override;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<UserInterface> */
final readonly class CurrentUserProvider implements ProviderInterface
{
    public function __construct(
        private AuthSessionInterface $session,
    ) {
    }

    #[Override]
    public function get(): UserInterface
    {
        return $this->session->currentUser();
    }
}
