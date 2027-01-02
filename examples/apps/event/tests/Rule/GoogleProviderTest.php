<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use GuzzleHttp\Client;
use MyVendor\Event\Provider\GoogleProvider;
use Override;
use PHPUnit\Framework\TestCase;

use function putenv;

final class GoogleProviderTest extends TestCase
{
    private const array SETTINGS = ['EVENT_GOOGLE_CLIENT_ID' => 'id', 'EVENT_GOOGLE_CLIENT_SECRET' => 'secret', 'EVENT_ALLOWED_ORIGIN' => 'https://event.example.com'];

    #[Override]
    protected function setUp(): void
    {
        foreach (self::SETTINGS as $name => $value) {
            putenv("{$name}={$value}");
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach (self::SETTINGS as $name => $value) {
            putenv($name);
        }
    }

    public function testRequestsToGoogleEndInTime(): void
    {
        $http = (new GoogleProvider())->get()->getHttpClient();

        $this->assertInstanceOf(Client::class, $http);
        $this->assertSame(5, $http->getConfig('timeout'));
    }
}
