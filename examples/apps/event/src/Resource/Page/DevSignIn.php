<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Resource\Exception\ResourceNotFoundException;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\PickedIdentityProvider;

/** Picks who signs in, for trying the app. Not found outside the `dev` and `fake` contexts. */
class DevSignIn extends ResourceObject
{
    public function __construct(
        private readonly IdentityProviderInterface $identityProvider,
    ) {
    }

    public function onGet(string $state): static
    {
        if (! $this->identityProvider instanceof PickedIdentityProvider) {
            throw new ResourceNotFoundException('page://self/dev-sign-in');
        }

        $this->body = ['state' => $state, 'organizers' => $this->identityProvider->organizers()];

        return $this;
    }
}
