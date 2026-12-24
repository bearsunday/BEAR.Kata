<?php

declare(strict_types=1);

namespace BEAR\Kata\Provider;

use BEAR\Kata\Exception\SocialLoginFailedException;
use BEAR\Kata\Service\SocialLogin\SocialClientInterface;
use BEAR\Kata\Service\SocialLogin\SocialProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

use function getenv;
use function json_encode;
use function parse_str;
use function parse_url;
use function putenv;

use const JSON_THROW_ON_ERROR;
use const PHP_URL_QUERY;

/** Only the HTTP answers are scripted; the URLs, parameters and parsing are the real ones. */
final class SocialClientsProviderTest extends TestCase
{
    private const string REDIRECT_URI = 'https://kata.example.com/login-callback';

    /** The pair in RFC 7636, Appendix B. */
    private const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
    private const string CODE_CHALLENGE = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

    private const array ENV = [
        'SOCIAL_LOGIN_REDIRECT_URI' => self::REDIRECT_URI,
        'GOOGLE_CLIENT_ID' => 'google-id',
        'GOOGLE_CLIENT_SECRET' => 'google-secret',
        'FACEBOOK_CLIENT_ID' => 'facebook-id',
        'FACEBOOK_CLIENT_SECRET' => 'facebook-secret',
    ];

    /** @var array<string, string|false> */
    private array $savedEnv = [];

    /** @var array<int, array{request: Request}> */
    private array $history = [];

    protected function setUp(): void
    {
        foreach (self::ENV as $name => $value) {
            $this->savedEnv[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    /** @return array<string, array{SocialProvider, array<string, string>, string, string, array<string, mixed>, string}> */
    public static function providers(): array
    {
        return [
            'google' => [
                SocialProvider::Google,
                ['client_id' => 'google-id', 'scope' => 'openid profile'],
                'https://oauth2.googleapis.com/token',
                'https://openidconnect.googleapis.com/v1/userinfo',
                ['sub' => '1098', 'name' => 'Grace', 'picture' => 'https://example.com/a.png'],
                '1098',
            ],
            'facebook' => [
                SocialProvider::Facebook,
                ['client_id' => 'facebook-id', 'scope' => 'public_profile'],
                'https://graph.facebook.com/v27.0/oauth/access_token',
                'https://graph.facebook.com/v27.0/me?fields=id,name',
                ['id' => '2077', 'name' => 'Grace'],
                '2077',
            ],
        ];
    }

    /**
     * @param array<string, string> $authorization
     * @param array<string, mixed>  $profile
     */
    #[DataProvider('providers')]
    public function testLoginFlow(
        SocialProvider $provider,
        array $authorization,
        string $tokenUrl,
        string $profileUrl,
        array $profile,
        string $subject,
    ): void {
        $client = $this->client($provider, $this->json(200, ['access_token' => 'token-1']), $this->json(200, $profile));

        parse_str((string) parse_url($client->authorizationUrl('state-1', self::CODE_VERIFIER), PHP_URL_QUERY), $query);
        $this->assertEquals(
            $authorization + [
                'response_type' => 'code',
                'state' => 'state-1',
                'redirect_uri' => self::REDIRECT_URI,
                'code_challenge' => self::CODE_CHALLENGE,
                'code_challenge_method' => 'S256',
            ],
            $query,
        );

        $identity = $client->identity('code-1', self::CODE_VERIFIER);

        $this->assertSame($provider, $identity->provider);
        $this->assertSame($subject, $identity->subject);
        $this->assertSame('Grace', $identity->name);
        $this->assertSame($tokenUrl, (string) $this->history[0]['request']->getUri());
        parse_str((string) $this->history[0]['request']->getBody(), $exchange);
        $this->assertSame('code-1', $exchange['code']);
        $this->assertSame(self::CODE_VERIFIER, $exchange['code_verifier']);
        $this->assertSame(self::REDIRECT_URI, $exchange['redirect_uri']);
        $this->assertSame($profileUrl, (string) $this->history[1]['request']->getUri());
        $this->assertSame('Bearer token-1', $this->history[1]['request']->getHeaderLine('Authorization'));
    }

    /** @return array<string, array{list<Response|Throwable>}> */
    public static function failures(): array
    {
        $token = new Response(200, ['Content-Type' => 'application/json'], '{"access_token":"token-1"}');

        return [
            'error as a string' => [[new Response(400, ['Content-Type' => 'application/json'], '{"error":"invalid_grant"}')]],
            'error as an object' => [
                [
                    new Response(400, ['Content-Type' => 'application/json'], '{"error":{"message":"Invalid code","code":100}}'),
                ],
            ],
            'no access token' => [[new Response(200, ['Content-Type' => 'application/json'], '{}')]],
            'an HTML error page' => [[new Response(502, ['Content-Type' => 'text/html'], '<h1>Bad gateway</h1>')]],
            'no connection' => [[new ConnectException('timed out', new Request('POST', 'https://example.com'))]],
            'profile refused' => [[$token, new Response(401, ['Content-Type' => 'application/json'], '{"error":"invalid_token"}')]],
            'profile without a subject' => [[$token, new Response(200, ['Content-Type' => 'application/json'], '{"name":"Grace"}')]],
            'profile with an empty subject' => [[$token, new Response(200, ['Content-Type' => 'application/json'], '{"id":""}')]],
        ];
    }

    /** @param list<Response|Throwable> $answers */
    #[DataProvider('failures')]
    public function testProviderFailureIsALoginFailure(array $answers): void
    {
        $client = $this->client(SocialProvider::Facebook, ...$answers);

        $this->expectException(SocialLoginFailedException::class);
        $client->identity('code-1', self::CODE_VERIFIER);
    }

    public function testMissingNameIsAllowed(): void
    {
        $client = $this->client(
            SocialProvider::Facebook,
            $this->json(200, ['access_token' => 'token-1']),
            $this->json(200, ['id' => '2077']),
        );

        $this->assertSame('', $client->identity('code-1', self::CODE_VERIFIER)->name);
    }

    public function testProviderWithoutASecretIsNotOffered(): void
    {
        putenv('FACEBOOK_CLIENT_SECRET=');
        $this->assertSame([SocialProvider::Google], (new SocialClientsProvider(new Client()))->get()->providers());

        putenv('SOCIAL_LOGIN_REDIRECT_URI=');
        $this->assertSame([], (new SocialClientsProvider(new Client()))->get()->providers());
    }

    private function client(SocialProvider $provider, Response|Throwable ...$answers): SocialClientInterface
    {
        $stack = HandlerStack::create(new MockHandler($answers));
        $stack->push(Middleware::history($this->history));
        $client = (new SocialClientsProvider(new Client(['handler' => $stack])))->get()->get($provider);
        $this->assertNotNull($client);

        return $client;
    }

    /** @param array<string, mixed> $body */
    private function json(int $code, array $body): Response
    {
        return new Response($code, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
