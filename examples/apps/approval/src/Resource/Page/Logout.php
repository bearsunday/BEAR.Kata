<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Csrf\CsrfTokenInterface;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Service\Auth\AuthSessionInterface;

class Logout extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly CsrfTokenInterface $csrfToken,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(): static
    {
        $this->session->logout();
        $this->csrfToken->clear();
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/login';

        return $this;
    }
}
