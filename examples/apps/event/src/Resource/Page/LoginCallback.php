<?php

declare(strict_types=1);

namespace MyVendor\Event\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Event\Service\Auth\AuthSessionInterface;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\OrganizerDirectory;
use MyVendor\Event\Service\PageResponseInterface;

/** Where the sign-in service sends the browser back, with the `state` that Login issued. */
class LoginCallback extends ResourceObject
{
    private const string NOT_CONFIRMED = 'ログインを確かめられませんでした。もう一度ログインしてください';
    private const string NOT_AN_ORGANIZER = 'ログインできるのは、登録された主催者だけです';

    public function __construct(
        private readonly AuthSessionInterface $session,
        private readonly IdentityProviderInterface $identityProvider,
        private readonly OrganizerDirectory $organizers,
        private readonly PageResponseInterface $response,
    ) {
    }

    /** Without `code` the person has declined at the sign-in service. */
    public function onGet(string $code = '', string $state = ''): static
    {
        $identity = $this->session->consumeState($state) && $code !== '' ? $this->identityProvider->identity($code) : null;
        if ($identity === null) {
            return $this->refuse(Code::UNAUTHORIZED, self::NOT_CONFIRMED);
        }

        $organizer = $this->organizers->signIn($identity);
        if ($organizer === null) {
            return $this->refuse(Code::FORBIDDEN, self::NOT_AN_ORGANIZER);
        }

        $this->session->login($organizer);

        return $this->response->seeOther($this, '/organizer-events');
    }

    private function refuse(int $code, string $message): static
    {
        $this->code = $code;
        $this->body = ['message' => $message];

        return $this;
    }
}
