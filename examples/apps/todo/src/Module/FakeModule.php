<?php

declare(strict_types=1);

namespace MyVendor\Todo\Module;

use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Todo\Fake\FakeIdGenerator;
use MyVendor\Todo\Fake\FakeSqlQuery;
use MyVendor\Todo\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/** The `fake` context: var/fake/*.jsonl in memory, a fixed clock and sequential ids. */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-01-15T09:00:00Z'));
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
