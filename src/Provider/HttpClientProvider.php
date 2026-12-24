<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Ray\Di\ProviderInterface;

/** @implements ProviderInterface<ClientInterface> */
final class HttpClientProvider implements ProviderInterface
{
    /** Guzzle waits forever by default, and the person logging in waits with it. */
    private const int TIMEOUT_SECONDS = 10;

    public function get(): ClientInterface
    {
        return new Client(['timeout' => self::TIMEOUT_SECONDS]);
    }
}
