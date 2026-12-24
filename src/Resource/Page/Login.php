<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Kata\Service\SocialLogin\LoginAttempt;
use BEAR\Kata\Service\SocialLogin\MemberGuard;
use BEAR\Kata\Service\SocialLogin\MemberSessionInterface;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use Koriym\HttpConstants\StatusCode;

/** @property array{providers?: list<SocialProvider>} $body */
#[NoHttpCache]
class Login extends ResourceObject
{
    public function __construct(
        private readonly SocialClients $clients,
        private readonly MemberSessionInterface $session,
        private readonly MemberGuard $guard,
    ) {
    }

    public function onGet(): static
    {
        if ($this->guard->current() !== null) {
            $this->code = StatusCode::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = '/account';
            $this->body = [];

            return $this;
        }

        $this->body = ['providers' => $this->clients->providers()];

        return $this;
    }

    /** @SuppressWarnings("PHPMD.StaticAccess") named constructor */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(SocialProvider $provider): static
    {
        $client = $this->clients->get($provider);
        if ($client === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['providers' => $this->clients->providers()];

            return $this;
        }

        $attempt = LoginAttempt::start($provider, null);
        $state = $this->session->issueState($attempt);
        $this->code = StatusCode::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = $client->authorizationUrl($state, $attempt->codeVerifier);
        $this->body = [];

        return $this;
    }
}
