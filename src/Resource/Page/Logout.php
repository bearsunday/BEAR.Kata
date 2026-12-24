<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{} $body */
class Logout extends ResourceObject
{
    public function __construct(
        private readonly MemberSessionInterface $session,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(): static
    {
        $this->session->logout();
        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/';
        $this->body = [];

        return $this;
    }
}
