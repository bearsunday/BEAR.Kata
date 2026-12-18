<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Exception\ResourceNotFoundException;
use BEAR\Resource\ResourceObject;
use MyVendor\Approval\Service\Auth\DevIdentityProvider;
use MyVendor\Approval\Service\Auth\IdentityProviderInterface;

/** The user picker of DevIdentityProvider. Not found unless that provider is bound. */
class DevSignIn extends ResourceObject
{
    public function __construct(
        private readonly IdentityProviderInterface $identityProvider,
    ) {
    }

    public function onGet(string $state): static
    {
        if (! $this->identityProvider instanceof DevIdentityProvider) {
            throw new ResourceNotFoundException('Dev sign-in is off');
        }

        $this->body = ['state' => $state, 'staff' => $this->identityProvider->staff()];

        return $this;
    }
}
