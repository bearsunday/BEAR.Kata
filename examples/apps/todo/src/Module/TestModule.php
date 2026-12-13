<?php

declare(strict_types=1);

namespace MyVendor\Todo\Module;

use MyVendor\Todo\Fake\FakeClock;
use MyVendor\Todo\Fake\FakeIdGenerator;
use MyVendor\Todo\Fake\FakeSqlQuery;
use MyVendor\Todo\Service\ClockInterface;
use MyVendor\Todo\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/** The `test` context: var/fake/*.jsonl in memory, a fixed clock and sequential ids. */
final class TestModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
