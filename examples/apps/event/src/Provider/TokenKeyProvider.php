<?php

declare(strict_types=1);

namespace MyVendor\Event\Provider;

use MyVendor\Event\Exception\TokenKeyException;
use Override;
use Ray\Di\ProviderInterface;

use function getenv;
use function strlen;

/**
 * Reads the key when a link is made or opened, so that the key is never written into the compiled container.
 *
 * @implements ProviderInterface<string>
 */
final class TokenKeyProvider implements ProviderInterface
{
    private const int MIN_LENGTH = 32;

    #[Override]
    public function get(): string
    {
        $key = (string) getenv('EVENT_TOKEN_KEY');
        if (strlen($key) < self::MIN_LENGTH) {
            throw new TokenKeyException();
        }

        return $key;
    }
}
