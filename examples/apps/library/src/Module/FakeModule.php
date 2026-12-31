<?php

declare(strict_types=1);

namespace MyVendor\Library\Module;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Library\Fake\FakeIdGenerator;
use MyVendor\Library\Fake\FakeSqlQuery;
use MyVendor\Library\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/**
 * The `fake` context: var/fake/*.jsonl in memory, a fixed clock and sequential ids.
 *
 * #[Transactional] begins and commits on an empty in-memory database; the data is in FakeSqlQuery.
 */
final class FakeModule extends AbstractModule
{
    /** 2027-01-20 10:00 in Japan, the "today" of var/fake */
    public const string NOW = '2027-01-20T01:00:00Z';

    #[Override]
    protected function configure(): void
    {
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable(self::NOW));
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind()->annotatedWith('fake_pdo_dsn')->toInstance('sqlite::memory:');
        $this->bind(ExtendedPdoInterface::class)->toConstructor(ExtendedPdo::class, ['dsn' => 'fake_pdo_dsn'])->in(Scope::SINGLETON);
    }
}
