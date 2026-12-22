<?php

declare(strict_types=1);

namespace MyVendor\Approval\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use DateTimeZone;
use MyVendor\Approval\Factory\MemberFactory;
use MyVendor\Approval\Factory\RequestFactory;
use MyVendor\Approval\Provider\CurrentUserProvider;
use MyVendor\Approval\Service\AppResponse;
use MyVendor\Approval\Service\AppResponseInterface;
use MyVendor\Approval\Service\ApproverDecision;
use MyVendor\Approval\Service\ApproverDecisionInterface;
use MyVendor\Approval\Service\Auth\AuthSessionInterface;
use MyVendor\Approval\Service\Auth\DevIdentityProvider;
use MyVendor\Approval\Service\Auth\IdentityProviderInterface;
use MyVendor\Approval\Service\Auth\MemberDirectory;
use MyVendor\Approval\Service\Auth\MemberGuard;
use MyVendor\Approval\Service\Auth\NativeAuthSession;
use MyVendor\Approval\Service\Auth\UnconfiguredIdentityProvider;
use MyVendor\Approval\Service\Auth\UserInterface;
use MyVendor\Approval\Service\DecisionRecorder;
use MyVendor\Approval\Service\DecisionRecorderInterface;
use MyVendor\Approval\Service\IdGeneratorInterface;
use MyVendor\Approval\Service\RequestAccess;
use MyVendor\Approval\Service\RequestAccessInterface;
use MyVendor\Approval\Service\UuidGenerator;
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
        $dsn = (string) (getenv('APPROVAL_DB_DSN') ?: 'sqlite:' . $appDir . '/var/db/approval.sqlite3');
        $this->install(new AuraSqlModule($dsn, (string) getenv('APPROVAL_DB_USER'), (string) getenv('APPROVAL_DB_PASSWORD')));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $this->bind(RequestFactory::class)->in(Scope::SINGLETON);
        $this->bind(MemberFactory::class)->in(Scope::SINGLETON);
        // The current time (DateTimeInterface) that Ray.MediaQuery binds is created in this timezone.
        $this->bind(DateTimeZone::class)->toInstance(new DateTimeZone('UTC'));
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
        $this->bind(AuthSessionInterface::class)->to(NativeAuthSession::class)->in(Scope::SINGLETON);
        $this->bind(IdentityProviderInterface::class)->to(getenv('APPROVAL_DEV_SIGN_IN') === '1' ? DevIdentityProvider::class : UnconfiguredIdentityProvider::class);
        $allowedOrigin = (string) getenv('APPROVAL_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
        $this->bind(MemberGuard::class);
        $this->bind(MemberDirectory::class)->in(Scope::SINGLETON);
        $this->bind(RequestAccessInterface::class)->to(RequestAccess::class)->in(Scope::SINGLETON);
        $this->bind(DecisionRecorderInterface::class)->to(DecisionRecorder::class);
        $this->bind(AppResponseInterface::class)->to(AppResponse::class)->in(Scope::SINGLETON);
        // Not a singleton: MemberGuard holds the member of the current request.
        $this->bind(ApproverDecisionInterface::class)->to(ApproverDecision::class);
        $this->bind(UserInterface::class)->toProvider(CurrentUserProvider::class);
    }
}
