<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Exception\ForbiddenException;
use BEAR\Kata\Query\AuthIdentityQueryInterface;
use BEAR\Kata\Service\Auth\AdminUser;
use BEAR\Kata\Service\Auth\UserInterface;
use BEAR\Kata\Service\Auth\Visitor;
use BEAR\Kata\Service\TokenAuth\BearerTokenInterface;
use BEAR\Kata\Service\TokenAuth\TokenVerifier;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<UserInterface> */
final readonly class TokenUserProvider implements ProviderInterface
{
    /** `auth_identities.provider` of the accounts the token issuer vouches for */
    public const string PROVIDER = 'token';

    public function __construct(
        private BearerTokenInterface $bearer,
        private TokenVerifier $verifier,
        private AuthIdentityQueryInterface $authIdentity,
    ) {
    }

    public function get(): UserInterface
    {
        $token = $this->bearer->value();
        if ($token === null) {
            return new Visitor();
        }

        $subject = $this->verifier->subject($token);
        $identity = $this->authIdentity->byProviderSubject(self::PROVIDER, $subject);
        if ($identity === null) {
            throw new ForbiddenException('No account is registered for this access token.');
        }

        return new AdminUser($subject, $identity->email, $identity->name, $identity->authorId);
    }
}
