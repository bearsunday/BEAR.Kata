<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Kata\Service\SocialLogin\SocialClients;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<SocialClients> */
final class FakeSocialClientsProvider implements ProviderInterface
{
    public function get(): SocialClients
    {
        $clients = [];
        foreach (SocialProvider::cases() as $provider) {
            $clients[$provider->value] = new FakeSocialClient($provider);
        }

        return new SocialClients($clients);
    }
}
