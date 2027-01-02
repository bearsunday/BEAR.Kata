<?php

declare(strict_types=1);

namespace BEAR\Kata\Resource\Page\Admin;

use BEAR\Kata\Fake\FakeBearerToken;
use BEAR\Kata\Fake\FakeTokenIssuer;
use BEAR\Kata\Fake\FakeTransfer;
use BEAR\Kata\Injector;
use BEAR\Kata\Provider\TokenUserProvider;
use BEAR\Kata\Query\AuthIdentityCommandInterface;
use BEAR\Kata\Service\Auth\AdminUser;
use BEAR\Kata\Service\TokenAuth\BearerTokenInterface;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Error\ThrowableHandlerInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use DateTimeImmutable;
use DateTimeInterface;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Ray\Di\InjectorInterface;
use Throwable;

use function getenv;
use function json_encode;
use function putenv;

use const JSON_THROW_ON_ERROR;

/** The admin pages are the ones the session login guards; only the context differs. */
final class TokenAuthTest extends TestCase
{
    private static FakeTokenIssuer $issuer;

    /** @var array<string, string|false> */
    private array $savedEnv = [];

    public static function setUpBeforeClass(): void
    {
        self::$issuer = new FakeTokenIssuer();
    }

    protected function setUp(): void
    {
        foreach (self::$issuer->env() as $name => $value) {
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

    public function testRegisteredSubjectBecomesTheCurrentUser(): void
    {
        $ro = $this->request(self::$issuer->token());

        $this->assertSame(200, $ro->code);
        $this->assertInstanceOf(AdminUser::class, $ro->body['admin']);
        $this->assertSame(1, $ro->body['admin']->authorId());
        $this->assertSame('private, no-store, no-cache, must-revalidate', $ro->headers['Cache-Control']);
    }

    public function testRequestWithoutTokenIsAskedForOne(): void
    {
        $ro = $this->request(null);

        $this->assertSame(401, $ro->code);
        $this->assertSame('Bearer', $ro->headers['WWW-Authenticate']);
        $this->assertSame('Authentication required', $ro->body['message']);
    }

    public function testBadTokenIsNotAVisitor(): void
    {
        foreach ([self::$issuer->token(['exp' => FakeTokenIssuer::NOW - 3600]), 'abc', ''] as $token) {
            $ro = $this->request($token);

            $this->assertSame(401, $ro->code);
            $this->assertSame('Bearer error="invalid_token"', $ro->headers['WWW-Authenticate']);
            $this->assertSame(
                ['code' => 401, 'message' => 'The access token is invalid or has expired.'],
                $ro->body,
            );
        }
    }

    public function testUnknownSubjectIsForbidden(): void
    {
        $ro = $this->request(self::$issuer->token(['sub' => 'stranger']));

        $this->assertSame(403, $ro->code);
        $this->assertArrayNotHasKey('WWW-Authenticate', $ro->headers);
        $this->assertStringNotContainsString('stranger', json_encode($ro->body, JSON_THROW_ON_ERROR));
    }

    /** A resource that does not ask who the user is never looks at the token. */
    public function testPublicResourceIgnoresTheToken(): void
    {
        $this->assertSame(200, $this->request('abc', 'app://self/categories')->code);
    }

    private function request(string|null $token, string $uri = 'page://self/admin/index'): ResourceObject
    {
        $transfer = new FakeTransfer();
        $injector = $this->injector($token, $transfer);
        $injector->getInstance(AuthIdentityCommandInterface::class)
            ->add(TokenUserProvider::PROVIDER, FakeTokenIssuer::SUBJECT, 1, 'evelyn.moore1@example.com', 'Evelyn Moore');
        try {
            return $injector->getInstance(ResourceInterface::class)->get($uri);
        } catch (Throwable $e) {
            $injector->getInstance(ThrowableHandlerInterface::class)->handle($e, new Request())->transfer();
        }

        $this->assertNotNull($transfer->captured);

        return $transfer->captured;
    }

    private function injector(string|null $token, FakeTransfer $transfer): InjectorInterface
    {
        return Injector::getOverrideInstance('token-test-hal-app', new class ($token, $transfer) extends AbstractModule {
            public function __construct(
                private readonly string|null $token,
                private readonly FakeTransfer $transfer,
            ) {
                parent::__construct();
            }

            protected function configure(): void
            {
                $this->bind(BearerTokenInterface::class)->toInstance(new FakeBearerToken($this->token));
                $this->bind(DateTimeInterface::class)
                    ->toInstance(new DateTimeImmutable('@' . FakeTokenIssuer::NOW));
                $this->bind(TransferInterface::class)->toInstance($this->transfer);
            }
        });
    }
}
