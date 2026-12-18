<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Service\Auth\AuthInterface;
use BEAR\Kata\Service\Auth\AuthSessionInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{} $body */
class Login extends ResourceObject
{
    public function __construct(
        private readonly AuthInterface $auth,
        private readonly AuthSessionInterface $session,
    ) {
    }

    public function onGet(): static
    {
        $state = $this->session->issueState();
        $this->code = StatusCode::FOUND;
        $this->headers[ResponseHeader::LOCATION] = $this->auth->getAuthorizationUrl($state);
        $this->body = [];

        return $this;
    }
}
