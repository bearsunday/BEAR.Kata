<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use DateTimeZone;
use MyVendor\Library\Factory\MemberFactory;
use MyVendor\Library\Provider\TokenUserProvider;
use MyVendor\Library\Service\AppResponse;
use MyVendor\Library\Service\AppResponseInterface;
use MyVendor\Library\Service\Auth\AccessTokenInterface;
use MyVendor\Library\Service\Auth\AuthSessionInterface;
use MyVendor\Library\Service\Auth\BearerAccessToken;
use MyVendor\Library\Service\Auth\NativeAuthSession;
use MyVendor\Library\Service\Auth\PhpSession;
use MyVendor\Library\Service\Auth\SignIn;
use MyVendor\Library\Service\Auth\SignInInterface;
use MyVendor\Library\Service\Auth\UserGuard;
use MyVendor\Library\Service\Auth\UserInterface;
use MyVendor\Library\Service\Circulation\Circulation;
use MyVendor\Library\Service\Circulation\CirculationInterface;
use MyVendor\Library\Service\Circulation\JapanCalendar;
use MyVendor\Library\Service\Circulation\JapanCalendarInterface;
use MyVendor\Library\Service\IdGeneratorInterface;
use MyVendor\Library\Service\Throttle;
use MyVendor\Library\Service\ThrottleInterface;
use MyVendor\Library\Service\UuidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;

use function getenv;

final class AppModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        $this->install(new PermissionModule());
        $dsn = (string) getenv('LIBRARY_DB_DSN');
        $this->install(new AuraSqlModule($dsn === '' ? 'sqlite:' . $appDir . '/var/db/library.sqlite3' : $dsn));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $allowedOrigin = (string) getenv('LIBRARY_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
        // The current time (DateTimeInterface) that Ray.MediaQuery binds is created in this timezone.
        $this->bind(DateTimeZone::class)->toInstance(new DateTimeZone('UTC'));
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
        $this->bind(MemberFactory::class)->in(Scope::SINGLETON);
        $this->bind(AppResponseInterface::class)->to(AppResponse::class)->in(Scope::SINGLETON);
        // Not singletons: they hold the current time or the user of the current request.
        $this->bind(JapanCalendarInterface::class)->to(JapanCalendar::class);
        $this->bind(CirculationInterface::class)->to(Circulation::class);
        $this->bind(ThrottleInterface::class)->to(Throttle::class);
        $this->bind(SignInInterface::class)->to(SignIn::class);
        $this->bind(AccessTokenInterface::class)->to(BearerAccessToken::class);
        $this->bind(PhpSession::class);
        $this->bind(AuthSessionInterface::class)->to(NativeAuthSession::class);
        $this->bind(UserGuard::class);
        // The API signs in with a token; HtmlModule changes this to the session.
        $this->bind(UserInterface::class)->toProvider(TokenUserProvider::class);
    }
}
