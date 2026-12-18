<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use MyVendor\SalesImport\Fake\FakeClock;
use MyVendor\SalesImport\Fake\FakeIdGenerator;
use MyVendor\SalesImport\Fake\FakeNoticeMailer;
use MyVendor\SalesImport\Service\ClockInterface;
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
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(NoticeMailerInterface::class)->to(FakeNoticeMailer::class)->in(Scope::SINGLETON);
    }
}
