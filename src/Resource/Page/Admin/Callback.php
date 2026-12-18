<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Service\Auth\AuthInterface;
use BEAR\Kata\Service\Auth\AuthorIdentityResolver;
use BEAR\Kata\Service\Auth\AuthSessionInterface;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use Throwable;

/** @property array{message: string}|array{} $body */
class Callback extends ResourceObject
{
    public function __construct(
        private readonly AuthInterface $auth,
        private readonly AuthSessionInterface $session,
        private readonly AuthorIdentityResolver $identity,
    ) {
    }

    public function onGet(string $code = '', string $state = ''): static
    {
        if ($code === '' || ! $this->session->consumeState($state)) {
            $this->code = Code::UNAUTHORIZED;
            $this->body = ['message' => 'Authentication failed'];

            return $this;
        }

        try {
            $user = $this->auth->authenticate($code, $state);
        } catch (Throwable) {
            $this->code = Code::UNAUTHORIZED;
            $this->body = ['message' => 'Authentication failed'];

            return $this;
        }

        $authorId = $this->identity->resolveAuthorId($user);
        if ($authorId === null) {
            $this->code = Code::FORBIDDEN;
            $this->body = ['message' => 'Forbidden'];

            return $this;
        }

        $this->session->login($user, $authorId);
        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/admin/index';
        $this->body = [];

        return $this;
    }
}
