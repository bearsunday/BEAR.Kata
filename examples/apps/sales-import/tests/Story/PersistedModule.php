<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\SalesImport\Fake\FakeIdGenerator;
use MyVendor\SalesImport\Fake\FakeNoticeMailer;
use MyVendor\SalesImport\Service\IdGeneratorInterface;
use MyVendor\SalesImport\Service\Notice\NoticeMailerInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on a copy of var/db/test.sqlite3, with the clock, the ids and the notices of the `fake` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly string $db,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind()->annotatedWith('persisted_pdo_dsn')->toInstance('sqlite:' . $this->db);
        $this->bind(ExtendedPdoInterface::class)->toConstructor(ExtendedPdo::class, ['dsn' => 'persisted_pdo_dsn'])->in(Scope::SINGLETON);
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-12-18T01:00:00Z'));
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(NoticeMailerInterface::class)->to(FakeNoticeMailer::class)->in(Scope::SINGLETON);
    }
}
