<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use DateTimeZone;
use MyVendor\Event\Attribute\OrganizerOnly;
use MyVendor\Event\Attribute\RateLimiter;
use MyVendor\Event\Factory\ApplicationFactory;
use MyVendor\Event\Factory\EventFactory;
use MyVendor\Event\Interceptor\OrganizerOnlyInterceptor;
use MyVendor\Event\Interceptor\RateLimiterInterceptor;
use MyVendor\Event\Provider\TokenKeyProvider;
use MyVendor\Event\Service\ApplicantSheet;
use MyVendor\Event\Service\ApplicationTokenInterface;
use MyVendor\Event\Service\AppResponse;
use MyVendor\Event\Service\AppResponseInterface;
use MyVendor\Event\Service\Auth\UserInterface;
use MyVendor\Event\Service\Auth\Visitor;
use MyVendor\Event\Service\EventSchedule;
use MyVendor\Event\Service\EventTransition;
use MyVendor\Event\Service\EventTransitionInterface;
use MyVendor\Event\Service\IdGeneratorInterface;
use MyVendor\Event\Service\SeatKeeper;
use MyVendor\Event\Service\SeatKeeperInterface;
use MyVendor\Event\Service\SignedApplicationToken;
use MyVendor\Event\Service\Throttle;
use MyVendor\Event\Service\ThrottleInterface;
use MyVendor\Event\Service\UuidGenerator;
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
        $dsn = (string) getenv('EVENT_DB_DSN');
        $this->install(new AuraSqlModule($dsn === '' ? 'sqlite:' . $appDir . '/var/db/event.sqlite3' : $dsn, (string) getenv('EVENT_DB_USER'), (string) getenv('EVENT_DB_PASSWORD')));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        // The interceptors of a method run in the order of its attributes.
        $this->bindInterceptor($this->matcher->any(), $this->matcher->annotatedWith(OrganizerOnly::class), [OrganizerOnlyInterceptor::class]);
        $this->bind(ThrottleInterface::class)->to(Throttle::class);
        $this->bindInterceptor($this->matcher->any(), $this->matcher->annotatedWith(RateLimiter::class), [RateLimiterInterceptor::class]);
        // The current time (DateTimeInterface) that Ray.MediaQuery binds is created in this timezone.
        $this->bind(DateTimeZone::class)->toInstance(new DateTimeZone('UTC'));
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
        $this->bind(EventFactory::class)->in(Scope::SINGLETON);
        $this->bind(ApplicationFactory::class)->in(Scope::SINGLETON);
        $this->bind(EventSchedule::class)->in(Scope::SINGLETON);
        $this->bind(ApplicantSheet::class)->in(Scope::SINGLETON);
        $this->bind(AppResponseInterface::class)->to(AppResponse::class)->in(Scope::SINGLETON);
        // Not singletons: they hold the current time.
        $this->bind(SeatKeeperInterface::class)->to(SeatKeeper::class);
        $this->bind(EventTransitionInterface::class)->to(EventTransition::class);
        $this->bind(ApplicationTokenInterface::class)->to(SignedApplicationToken::class);
        $this->bind()->annotatedWith('token_key')->toProvider(TokenKeyProvider::class);
        $this->bind(UserInterface::class)->to(Visitor::class);
    }
}
