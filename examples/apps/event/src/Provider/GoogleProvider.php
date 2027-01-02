<?php

declare(strict_types=1);

namespace MyVendor\Event\Provider;

use League\OAuth2\Client\Provider\Google;
use MyVendor\Event\Exception\SignInNotConfiguredException;
use Override;
use Ray\Di\ProviderInterface;

use function getenv;
use function in_array;

/**
 * Reads the settings at sign-in, so that the secret is never written into the compiled container.
 *
 * @implements ProviderInterface<Google>
 */
final class GoogleProvider implements ProviderInterface
{
    private const int TIMEOUT_SECONDS = 5;

    #[Override]
    public function get(): Google
    {
        $clientId = (string) getenv('EVENT_GOOGLE_CLIENT_ID');
        $clientSecret = (string) getenv('EVENT_GOOGLE_CLIENT_SECRET');
        $origin = (string) getenv('EVENT_ALLOWED_ORIGIN');
        if (in_array('', [$clientId, $clientSecret, $origin], true)) {
            throw new SignInNotConfiguredException();
        }

        return new Google([
            'clientId' => $clientId,
            'clientSecret' => $clientSecret,
            'redirectUri' => $origin . '/login-callback',
            'timeout' => self::TIMEOUT_SECONDS,
        ]);
    }
}
