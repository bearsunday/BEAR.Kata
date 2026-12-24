<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Kata\Exception\SocialLoginFailedException;
use BEAR\Kata\Service\SocialLogin\MemberRegistrar;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;
use Psr\Log\LoggerInterface;

/** @property array{message?: string} $body */
class LoginCallback extends ResourceObject
{
    public function __construct(
        private readonly SocialClients $clients,
        private readonly MemberSessionInterface $session,
        private readonly MemberRegistrar $registrar,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** The provider sends no `$code` when the person cancels. */
    public function onGet(string $code = '', string $state = ''): static
    {
        $attempt = $this->session->consumeState($state);
        $client = $attempt === null || $code === '' ? null : $this->clients->get($attempt->provider);
        if ($attempt === null || $client === null) {
            return $this->refuse(Code::UNAUTHORIZED, 'The login was cancelled or has expired.');
        }

        if ($attempt->linkTo !== null && $attempt->linkTo !== $this->session->memberId()) {
            return $this->refuse(Code::UNAUTHORIZED, 'Log in again to add an account.');
        }

        try {
            $identity = $client->identity($code, $attempt->codeVerifier);
        } catch (SocialLoginFailedException $e) {
            $this->logger->warning('Social login failed: ' . $e->getMessage());

            return $this->refuse(Code::UNAUTHORIZED, 'The login could not be confirmed.');
        }

        if ($attempt->linkTo === null) {
            $this->session->login($this->registrar->signIn($identity)->id);
        } elseif (! $this->registrar->link($attempt->linkTo, $identity)) {
            return $this->refuse(StatusCode::CONFLICT, 'That account already belongs to another member.');
        }

        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/account';
        $this->body = [];

        return $this;
    }

    private function refuse(int $code, string $message): static
    {
        $this->code = $code;
        $this->body = ['message' => $message];

        return $this;
    }
}
