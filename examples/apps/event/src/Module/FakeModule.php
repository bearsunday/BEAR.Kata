<?php

declare(strict_types=1);

namespace MyVendor\Event\Module;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use MyVendor\Event\Fake\FakeIdGenerator;
use MyVendor\Event\Fake\FakeSqlQuery;
use MyVendor\Event\Fake\FixedModule;
use MyVendor\Event\Service\Auth\IdentityProviderInterface;
use MyVendor\Event\Service\Auth\OrganizerDirectoryInterface;
use MyVendor\Event\Service\Auth\PickedIdentityProvider;
use MyVendor\Event\Service\Auth\PickedOrganizerDirectory;
use MyVendor\Event\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/**
 * The `fake` context: var/fake/*.jsonl in memory, with the clock and the key of FixedModule and sequential ids.
 *
 * #[Transactional] begins and commits on an empty in-memory database; the data is in FakeSqlQuery.
 */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new FixedModule());
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(IdentityProviderInterface::class)->to(PickedIdentityProvider::class);
        $this->bind(OrganizerDirectoryInterface::class)->to(PickedOrganizerDirectory::class);
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind()->annotatedWith('fake_pdo_dsn')->toInstance('sqlite::memory:');
        $this->bind(ExtendedPdoInterface::class)->toConstructor(ExtendedPdo::class, ['dsn' => 'fake_pdo_dsn'])->in(Scope::SINGLETON);
    }
}
