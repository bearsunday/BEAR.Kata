<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\AppMeta\Meta;
use BEAR\Csrf\Http\AllowedOrigin;
use BEAR\Package\Module;
use MyVendor\Event\Service\Auth\GoogleIdentityProvider;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\PickedIdentityProvider;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\Injector;

use function dirname;
use function getenv;
use function putenv;

/** The sign-in without a password, and POSTs without the origin check, stay in the demo and development contexts. */
final class SignInContextTest extends TestCase
{
    private const string ORIGIN = 'https://event.example.com';

    private string|false $origin;

    #[Override]
    protected function setUp(): void
    {
        $this->origin = getenv('EVENT_ALLOWED_ORIGIN');
        putenv('EVENT_ALLOWED_ORIGIN=' . self::ORIGIN);
    }

    #[Override]
    protected function tearDown(): void
    {
        putenv($this->origin === false ? 'EVENT_ALLOWED_ORIGIN' : 'EVENT_ALLOWED_ORIGIN=' . $this->origin);
    }

    /**
     * @param non-empty-string                        $context
     * @param class-string<IdentityProviderInterface> $identityProvider
     */
    #[DataProvider('contexts')]
    public function testSignInAndOriginCheckOfTheContext(string $context, string $identityProvider, string|null $allowedOrigin): void
    {
        // Not Injector::getInstance(): a prod context answers from the scripts an earlier run compiled.
        $injector = new Injector((new Module())(new Meta('MyVendor\Event', $context, dirname(__DIR__, 2)), $context));

        $this->assertInstanceOf($identityProvider, $injector->getInstance(IdentityProviderInterface::class));
        $this->assertSame($allowedOrigin, $injector->getInstance(AllowedOrigin::class)->value);
    }

    /** @return iterable<string, array{non-empty-string, class-string<IdentityProviderInterface>, string|null}> */
    public static function contexts(): iterable
    {
        yield 'production' => ['prod-html-app', GoogleIdentityProvider::class, self::ORIGIN];
        yield 'without a prefix' => ['html-app', GoogleIdentityProvider::class, self::ORIGIN];
        yield 'development' => ['dev-html-app', PickedIdentityProvider::class, self::ORIGIN];
        yield 'demo in the browser' => ['prod-demo-html-app', PickedIdentityProvider::class, null];
    }
}
