<?php

declare(strict_types=1);

namespace MyVendor\Approval\Resource\Page;

use BEAR\Csrf\CsrfTokenInterface;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Approval\Service\Auth\AuthSessionInterface;
use MyVendor\Approval\Service\Auth\IdentityProviderInterface;
use MyVendor\Approval\Service\Auth\MemberDirectory;

/** Where the sign-in service sends the browser back, with `code` and the `state` issued by Login. */
class LoginCallback extends ResourceObject
{
    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly IdentityProviderInterface $identityProvider,
        private readonly MemberDirectory $members,
        private readonly CsrfTokenInterface $csrfToken,
    ) {
    }

    public function onGet(string $code, string $state): static
    {
        if (! $this->session->consumeState($state)) {
            return $this->refuse(Code::BAD_REQUEST, 'サインインを確認できませんでした。もう一度お試しください');
        }

        $identity = $this->identityProvider->identity($code);
        $member = $identity === null ? null : $this->members->signIn($identity);
        if ($member === null) {
            return $this->refuse(Code::FORBIDDEN, '社内の登録された方だけがサインインできます');
        }

        $this->session->login($member);
        $this->csrfToken->clear();
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/';

        return $this;
    }

    private function refuse(int $code, string $message): static
    {
        $this->code = $code;
        $this->body = ['message' => $message];

        return $this;
    }
}
