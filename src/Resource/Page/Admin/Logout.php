<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Service\Auth\AuthSessionInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{message?: string} $body */
class Logout extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
    ) {
    }

    public function onGet(): static
    {
        $this->code = StatusCode::METHOD_NOT_ALLOWED;
        $this->body = ['message' => 'Method not allowed'];

        return $this;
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
