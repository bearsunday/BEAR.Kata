<?php

declare(strict_types=1);

namespace BEAR\Kata\Module;

use BEAR\Kata\Provide\Error\AuthChallengeInterface;
use BEAR\Kata\Provide\Error\BearerAuthChallenge;
use BEAR\Kata\Provider\TokenUserProvider;
use BEAR\Kata\Provider\TokenVerifierProvider;
use BEAR\Kata\Service\Auth\UserInterface;
use BEAR\Kata\Service\TokenAuth\BearerTokenInterface;
use BEAR\Kata\Service\TokenAuth\ServerBearerToken;
use BEAR\Kata\Service\TokenAuth\TokenVerifier;
use Override;
use Ray\Di\AbstractModule;

/**
 * Takes the current user from an access token instead of the session (context `token-hal-app`).
 *
 * The user and the verifier belong to one request, so neither is a singleton.
 */
final class TokenModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(BearerTokenInterface::class)->to(ServerBearerToken::class);
        $this->bind(TokenVerifier::class)->toProvider(TokenVerifierProvider::class);
        $this->bind(UserInterface::class)->toProvider(TokenUserProvider::class);
        $this->bind(AuthChallengeInterface::class)->to(BearerAuthChallenge::class);
    }
}
