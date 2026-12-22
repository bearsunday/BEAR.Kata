<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Module;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\SalesImport\Fake\FakeIdGenerator;
use MyVendor\SalesImport\Fake\FakeNoticeMailer;
use MyVendor\SalesImport\Fake\FakeSqlQuery;
use MyVendor\SalesImport\Service\IdGeneratorInterface;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/**
 * The `fake` context: var/fake/*.jsonl in memory, a fixed clock, sequential ids and notices kept in memory.
 *
 * #[Transactional] begins and commits on an empty in-memory database; the data is in FakeSqlQuery.
 */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind()->annotatedWith('fake_pdo_dsn')->toInstance('sqlite::memory:');
        $this->bind(ExtendedPdoInterface::class)->toConstructor(ExtendedPdo::class, ['dsn' => 'fake_pdo_dsn'])->in(Scope::SINGLETON);
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-12-18T01:00:00Z'));
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(NoticeMailerInterface::class)->to(FakeNoticeMailer::class)->in(Scope::SINGLETON);
    }
}
