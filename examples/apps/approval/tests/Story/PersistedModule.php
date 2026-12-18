<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use Aura\Sql\ExtendedPdoInterface;
use MyVendor\Approval\Fake\FakeClock;
use MyVendor\Approval\Fake\FakeIdGenerator;
use MyVendor\Approval\Service\ClockInterface;
use MyVendor\Approval\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on a copy of the test database, with the clock and ids of the `fake` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly ExtendedPdoInterface $pdo,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ExtendedPdoInterface::class)->toInstance($this->pdo);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
