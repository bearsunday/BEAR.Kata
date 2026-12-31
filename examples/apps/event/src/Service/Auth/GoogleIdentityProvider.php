<?php

declare(strict_types=1);

namespace MyVendor\Event\Service\Auth;

use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\GoogleUser;
use League\OAuth2\Client\Token\AccessToken;
use Override;
use Ray\Di\Di\Set;
use Ray\Di\ProviderInterface;

use function assert;

final readonly class GoogleIdentityProvider implements IdentityProviderInterface
{
    private const string PROVIDER = 'google';

    /** @param ProviderInterface<Google> $google Asked for only at a sign-in: the pages work without the settings of Google. */
    public function __construct(
        #[Set(Google::class)]
        private ProviderInterface $google,
    ) {
    }

    #[Override]
    public function authorizeUrl(string $state): string
    {
        return $this->google->get()->getAuthorizationUrl(['state' => $state]);
    }

    #[Override]
    public function identity(string $code): Identity|null
    {
        $google = $this->google->get();
        try {
            $token = $google->getAccessToken('authorization_code', ['code' => $code]);
            assert($token instanceof AccessToken);
            $user = $google->getResourceOwner($token);
        } catch (IdentityProviderException) {
            return null;
        }

        assert($user instanceof GoogleUser);

        return new Identity(self::PROVIDER, (string) $user->getId(), (string) $user->getEmail(), $user->isEmailTrustworthy());
    }
}
