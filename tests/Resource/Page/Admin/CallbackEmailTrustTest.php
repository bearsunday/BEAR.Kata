<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use Auth0\SDK\Contract\Auth0Interface;
use BEAR\Kata\Fake\FakeSqlQuery;
use BEAR\Kata\Injector;
use BEAR\Kata\Service\Auth\Auth0AuthProvider;
use BEAR\Kata\Service\Auth\AuthInterface;
use BEAR\Kata\Service\Auth\GoogleAuthProvider;
use BEAR\Resource\ResourceInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Provider\Google;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\MediaQuery\SqlQueryInterface;

use function array_column;
use function json_encode;

use const JSON_THROW_ON_ERROR;

/** Runs the real provider adapters: only the provider's own answer is scripted. */
final class CallbackEmailTrustTest extends TestCase
{
    private const array AUTHOR_PROFILE = [
        'sub' => 'first-login-subject',
        'name' => 'Evelyn Moore',
        'email' => 'evelyn.moore1@example.com',
    ];

    /** @return array<string, array{array<string, mixed>, int}> */
    public static function googleClaims(): array
    {
        return [
            'unverified' => [['email_verified' => false], 403],
            'no verification claim' => [[], 403],
            'verified, but the domain is not hosted by Google' => [['email_verified' => true], 403],
            'hosted domain, unverified' => [['email_verified' => false, 'hd' => 'example.com'], 403],
            'hosted domain, verified' => [['email_verified' => true, 'hd' => 'example.com'], 303],
        ];
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('googleClaims')]
    public function testGoogleEmailFindsTheAuthorOnlyWhenGoogleVouchesForIt(array $claims, int $code): void
    {
        $responses = new MockHandler([
            $this->json(['access_token' => 'token', 'token_type' => 'Bearer', 'expires_in' => 3600]),
            $this->json(self::AUTHOR_PROFILE + $claims),
        ]);
        $google = new Google(
            ['clientId' => 'id', 'clientSecret' => 'secret', 'redirectUri' => 'http://127.0.0.1:8081/admin/callback'],
            ['httpClient' => new Client(['handler' => HandlerStack::create($responses)])],
        );

        $this->assertFirstLogin($code, new GoogleAuthProvider($google));
    }

    /** @return array<string, array{array<string, mixed>, int}> */
    public static function auth0Claims(): array
    {
        return [
            'unverified' => [['email_verified' => false], 403],
            'no verification claim' => [[], 403],
            'verified' => [['email_verified' => true], 303],
        ];
    }

    /** @param array<string, mixed> $claims */
    #[DataProvider('auth0Claims')]
    public function testAuth0EmailFindsTheAuthorOnlyWhenVerified(array $claims, int $code): void
    {
        $auth0 = $this->createStub(Auth0Interface::class);
        $auth0->method('login')->willReturn('https://example.test/authorize');
        $auth0->method('exchange')->willReturn(true);
        $auth0->method('getUser')->willReturn(self::AUTHOR_PROFILE + $claims);

        $this->assertFirstLogin($code, new Auth0AuthProvider($auth0));
    }

    private function assertFirstLogin(int $code, AuthInterface $auth): void
    {
        $module = new class ($auth) extends AbstractModule {
            public function __construct(private readonly AuthInterface $auth)
            {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(AuthInterface::class)->toInstance($this->auth);
            }
        };
        $injector = Injector::getOverrideInstance('html-test-hal-api-app', $module);
        $resource = $injector->getInstance(ResourceInterface::class);
        $sql = $injector->getInstance(SqlQueryInterface::class);
        $this->assertInstanceOf(FakeSqlQuery::class, $sql);

        $resource->get('page://self/admin/login');
        $callback = $resource->get('page://self/admin/callback', ['code' => 'code', 'state' => 'fake-state']);

        $this->assertSame($code, $callback->code);
        $this->assertSame(
            $code === 303 ? ['auth_identity_add'] : [],
            array_column($sql->execLog, 'sqlId'),
        );
    }

    /** @param array<string, mixed> $body */
    private function json(array $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
