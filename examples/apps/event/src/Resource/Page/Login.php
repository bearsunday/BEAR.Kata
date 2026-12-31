<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\Auth\AuthSessionInterface;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\PageResponseInterface;

class Login extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly IdentityProviderInterface $identityProvider,
        private readonly PageResponseInterface $response,
    ) {
    }

    public function onGet(): static
    {
        return $this->response->seeOther($this, $this->identityProvider->authorizeUrl($this->session->issueState()));
    }
}
