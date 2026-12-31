<?php

declare(strict_types=1);

namespace MyVendor\Library\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Library\Service\Auth\AuthSessionInterface;
use MyVendor\Library\Service\Auth\SignInInterface;
use MyVendor\Library\Service\Auth\SignInRefusal;
use SensitiveParameter;

#[NoHttpCache]
class Login extends ResourceObject
{
    private const int TOO_MANY_REQUESTS = 429;

    public function __construct(
        private readonly SignInInterface $signIn,
        private readonly AuthSessionInterface $session,
    ) {
    }

    public function onGet(): static
    {
        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        int $memberId,
        #[SensitiveParameter]
        string $password,
    ): static {
        $verified = $this->signIn->verify($memberId, $password);
        if ($verified instanceof SignInRefusal) {
            $this->code = $verified === SignInRefusal::TooMany ? self::TOO_MANY_REQUESTS : Code::UNAUTHORIZED;
            $this->body = ['refusal' => $verified->inWords()];

            return $this;
        }

        $this->session->login($verified);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/';

        return $this;
    }
}
