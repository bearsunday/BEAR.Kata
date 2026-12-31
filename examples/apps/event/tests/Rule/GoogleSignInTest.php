<?php

declare(strict_types=1);

namespace MyVendor\Event\Rule;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Provider\Google;
use MyVendor\Event\Service\Auth\GoogleIdentityProvider;
use MyVendor\Event\Service\Auth\Identity;
use Override;
use PHPUnit\Framework\TestCase;
use Ray\Di\ProviderInterface;

use function json_encode;
use function parse_str;
use function parse_url;

use const JSON_THROW_ON_ERROR;
use const PHP_URL_QUERY;

/** What the app asks Google and what it makes of the answers, with no network. */
final class GoogleSignInTest extends TestCase
{
    private const string CALLBACK = 'https://event.example.com/login-callback';

    public function testBrowserIsSentToGoogleWithTheStateAndTheWayBack(): void
    {
        parse_str((string) parse_url($this->google()->authorizeUrl('a-state'), PHP_URL_QUERY), $query);

        $this->assertSame('a-state', $query['state']);
        $this->assertSame('openid email profile', $query['scope']);
        $this->assertSame(self::CALLBACK, $query['redirect_uri']);
    }

    public function testEmailGoogleHasVerifiedIsTrusted(): void
    {
        $user = ['sub' => 'g-1', 'email' => 'megumi@example.com', 'email_verified' => true, 'hd' => 'example.com'];

        $this->assertEquals(new Identity('google', 'g-1', 'megumi@example.com', true), $this->google([200, ['access_token' => 't']], [200, $user])->identity('a-code'));
    }

    public function testEmailGoogleHasNotVerifiedIsNotTrusted(): void
    {
        $user = ['sub' => 'g-1', 'email' => 'megumi@example.com', 'email_verified' => false];

        $this->assertFalse($this->google([200, ['access_token' => 't']], [200, $user])->identity('a-code')?->emailTrusted);
    }

    public function testCodeThatGoogleRefusesIsNobody(): void
    {
        $this->assertNull($this->google([400, ['error' => 'invalid_grant']])->identity('used-code'));
    }

    /** @param array{int, array<string, mixed>} ...$answers */
    private function google(array ...$answers): GoogleIdentityProvider
    {
        $responses = [];
        foreach ($answers as [$code, $body]) {
            $responses[] = new Response($code, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
        }

        $google = new Google(
            ['clientId' => 'id', 'clientSecret' => 'secret', 'redirectUri' => self::CALLBACK],
            ['httpClient' => new Client(['handler' => HandlerStack::create(new MockHandler($responses))])],
        );

        return new GoogleIdentityProvider(new class ($google) implements ProviderInterface {
            public function __construct(private readonly Google $google)
            {
            }

            #[Override]
            public function get(): Google
            {
                return $this->google;
            }
        });
    }
}
