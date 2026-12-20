<?php

declare(strict_types=1);

namespace MyVendor\Approval\Module;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use MyVendor\Approval\Fake\FakeClock;
use MyVendor\Approval\Fake\FakeIdGenerator;
use MyVendor\Approval\Fake\FakeSqlQuery;
use MyVendor\Approval\Service\Auth\UserInterface;
use MyVendor\Approval\Service\Auth\Visitor;
use MyVendor\Approval\Service\ClockInterface;
use MyVendor\Approval\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/** The `fake` context: var/fake/*.jsonl in memory, a fixed clock, sequential ids and no one signed in. */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(ExtendedPdoInterface::class)->toInstance(new ExtendedPdo('sqlite::memory:'));
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        $this->bind(UserInterface::class)->toInstance(new Visitor());
    }
}
