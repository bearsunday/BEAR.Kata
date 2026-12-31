<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Library\Service\Auth\AuthSessionInterface;

class Logout extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(): static
    {
        $this->session->logout();
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/login';

        return $this;
    }
}
