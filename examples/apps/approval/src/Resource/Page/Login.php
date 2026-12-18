<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Exception\SignInNotConfiguredException;
use MyVendor\Approval\Service\Auth\AuthSessionInterface;
use MyVendor\Approval\Service\Auth\IdentityProviderInterface;

class Login extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly IdentityProviderInterface $identityProvider,
    ) {
    }

    public function onGet(): static
    {
        try {
            $this->headers[ResponseHeader::LOCATION] = $this->identityProvider->authorizeUrl($this->session->issueState());
        } catch (SignInNotConfiguredException) {
            $this->code = Code::SERVICE_UNAVAILABLE;
            $this->body = ['message' => 'サインインの設定がまだありません。管理者に連絡してください'];

            return $this;
        }

        $this->code = Code::SEE_OTHER;

        return $this;
    }
}
