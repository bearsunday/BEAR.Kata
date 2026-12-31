<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\Auth\AuthSessionInterface;
use MyVendor\Event\Service\PageResponseInterface;

class Logout extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly PageResponseInterface $response,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(): static
    {
        $this->session->logout();

        return $this->response->seeOther($this, '/events');
    }
}
