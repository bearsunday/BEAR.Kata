<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Service\SocialLogin\OAuthSocialClient;
use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use GuzzleHttp\ClientInterface;
use League\OAuth2\Client\Provider\GenericProvider;
use Ray\Di\ProviderInterface;

use function getenv;
use function strtoupper;

/**
 * Builds a client for each provider whose `<PROVIDER>_CLIENT_ID` and `<PROVIDER>_CLIENT_SECRET` are set.
 *
 * @implements ProviderInterface<SocialClients>
 */
final readonly class SocialClientsProvider implements ProviderInterface
{
    public function __construct(private ClientInterface $http)
    {
    }

    public function get(): SocialClients
    {
        $redirectUri = (string) getenv('SOCIAL_LOGIN_REDIRECT_URI');
        $clients = [];
        foreach ($redirectUri === '' ? [] : SocialProvider::cases() as $provider) {
            $prefix = strtoupper($provider->value);
            $clientId = (string) getenv($prefix . '_CLIENT_ID');
            $clientSecret = (string) getenv($prefix . '_CLIENT_SECRET');
            if ($clientId === '' || $clientSecret === '') {
                continue;
            }

            $oauth = new GenericProvider(
                ['clientId' => $clientId, 'clientSecret' => $clientSecret, 'redirectUri' => $redirectUri]
                    + $this->endpoints($provider),
                ['httpClient' => $this->http],
            );
            $clients[$provider->value] = new OAuthSocialClient($provider, $oauth, $this->subjectKey($provider));
        }

        return new SocialClients($clients);
    }

    /** @return array{urlAuthorize: string, urlAccessToken: string, urlResourceOwnerDetails: string, scopes: string} */
    private function endpoints(SocialProvider $provider): array
    {
        return match ($provider) {
            SocialProvider::Google => [
                'urlAuthorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'urlAccessToken' => 'https://oauth2.googleapis.com/token',
                'urlResourceOwnerDetails' => 'https://openidconnect.googleapis.com/v1/userinfo',
                'scopes' => 'openid profile',
            ],
            SocialProvider::Facebook => [
                'urlAuthorize' => 'https://www.facebook.com/v27.0/dialog/oauth',
                'urlAccessToken' => 'https://graph.facebook.com/v27.0/oauth/access_token',
                'urlResourceOwnerDetails' => 'https://graph.facebook.com/v27.0/me?fields=id,name',
                'scopes' => 'public_profile',
            ],
        };
    }

    private function subjectKey(SocialProvider $provider): string
    {
        return match ($provider) {
            SocialProvider::Google => 'sub',
            SocialProvider::Facebook => 'id',
        };
    }
}
