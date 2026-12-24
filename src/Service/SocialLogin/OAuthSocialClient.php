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

use function is_int;
use function is_string;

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
    public function authorizationUrl(string $state): string
    {
        // null removes the legacy parameter GenericProvider adds by default.
        return $this->oauth->getAuthorizationUrl(['state' => $state, 'approval_prompt' => null]);
    }

    #[Override]
    public function identity(string $code): SocialIdentity
    {
        $profile = $this->profile($code);
        $subject = $profile[$this->subjectKey] ?? '';
        if ((! is_string($subject) && ! is_int($subject)) || $subject === '') {
            throw new SocialLoginFailedException($this->provider->value . ': the profile has no ' . $this->subjectKey);
        }

        $name = $profile['name'] ?? '';

        return new SocialIdentity($this->provider, (string) $subject, is_string($name) ? $name : '');
    }

    /** @return array<array-key, mixed> */
    private function profile(string $code): array
    {
        try {
            $token = $this->oauth->getAccessToken('authorization_code', ['code' => $code]);
            if (! $token instanceof AccessToken) {
                throw new UnexpectedValueException('Unexpected access token type');
            }

            return $this->oauth->getResourceOwner($token)->toArray();
        } catch (IdentityProviderException | GuzzleException | UnexpectedValueException | InvalidArgumentException $e) {
            throw new SocialLoginFailedException($this->provider->value . ': ' . $e->getMessage(), 0, $e);
        }
    }
}
