<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Kata\Exception\SocialLoginFailedException;
use BEAR\Kata\Service\SocialLogin\SocialClientInterface;
use BEAR\Kata\Service\SocialLogin\SocialIdentity;
use BEAR\Kata\Service\SocialLogin\SocialProvider;

/** The code decides who logs in: it becomes the subject. */
final readonly class FakeSocialClient implements SocialClientInterface
{
    public const string REJECTED_CODE = 'rejected';

    public function __construct(private SocialProvider $provider)
    {
    }

    public function authorizationUrl(string $state): string
    {
        return 'https://example.test/' . $this->provider->value . '/authorize?state=' . $state;
    }

    public function identity(string $code): SocialIdentity
    {
        if ($code === self::REJECTED_CODE) {
            throw new SocialLoginFailedException('client_secret is wrong');
        }

        return new SocialIdentity($this->provider, $code, 'Name of ' . $code);
    }
}
