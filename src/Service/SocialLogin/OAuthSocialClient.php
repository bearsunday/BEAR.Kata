<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Exception\SocialLoginFailedException;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Token\AccessToken;
use Override;
use UnexpectedValueException;

use function base64_encode;
use function hash;
use function is_int;
use function is_string;
use function rtrim;
use function strtr;

final readonly class OAuthSocialClient implements SocialClientInterface
{
    /** @param string $subjectKey the profile field that identifies the person */
    public function __construct(
        private SocialProvider $provider,
        private GenericProvider $oauth,
        private string $subjectKey,
    ) {
    }

    #[Override]
    public function authorizationUrl(string $state, string $codeVerifier): string
    {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        return $this->oauth->getAuthorizationUrl([
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => GenericProvider::PKCE_METHOD_S256,
            'approval_prompt' => null, // removes the legacy parameter GenericProvider adds by default
        ]);
    }

    #[Override]
    public function identity(string $code, string $codeVerifier): SocialIdentity
    {
        $profile = $this->profile($code, $codeVerifier);
        $subject = $profile[$this->subjectKey] ?? '';
        if ((! is_string($subject) && ! is_int($subject)) || $subject === '') {
            throw new SocialLoginFailedException($this->provider->value . ': the profile has no ' . $this->subjectKey);
        }

        $name = $profile['name'] ?? '';

        return new SocialIdentity($this->provider, (string) $subject, is_string($name) ? $name : '');
    }

    /** @return array<array-key, mixed> */
    private function profile(string $code, string $codeVerifier): array
    {
        try {
            $token = $this->oauth->getAccessToken('authorization_code', ['code' => $code, 'code_verifier' => $codeVerifier]);
            if (! $token instanceof AccessToken) {
                throw new SocialLoginFailedException($this->provider->value . ': unexpected access token type');
            }

            return $this->oauth->getResourceOwner($token)->toArray();
        } catch (IdentityProviderException | GuzzleException | UnexpectedValueException | InvalidArgumentException $e) {
            throw new SocialLoginFailedException($this->provider->value . ': ' . $e->getMessage(), 0, $e);
        }
    }
}
