<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\SocialLogin;

use BEAR\Kata\Types;

use function array_filter;
use function array_values;

/**
 * The configured providers; the login page offers these and no others.
 *
 * @psalm-import-type SocialClientMap from Types
 */
final readonly class SocialClients
{
    /** @param SocialClientMap $clients */
    public function __construct(private array $clients)
    {
    }

    public function get(SocialProvider $provider): SocialClientInterface|null
    {
        return $this->clients[$provider->value] ?? null;
    }

    /** @return list<SocialProvider> */
    public function providers(): array
    {
        return array_values(array_filter(
            SocialProvider::cases(),
            fn (SocialProvider $provider): bool => isset($this->clients[$provider->value]),
        ));
    }
}
