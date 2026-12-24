<?php

declare(strict_types=1);

namespace BEAR\Kata;

use BEAR\Kata\Service\SocialLogin\SocialClientInterface;
use BEAR\Kata\Service\SocialLogin\SocialProvider;

/**
 * Domain types; import with `@psalm-import-type`.
 *
 * @psalm-type SocialClientMap = array<value-of<SocialProvider>, SocialClientInterface>
 */
final class Types
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }
}
