<?php

declare(strict_types=1);

namespace MyVendor\Todo\Story;

use Aura\Sql\ExtendedPdoInterface;
use MyVendor\Todo\Fake\FakeClock;
use MyVendor\Todo\Fake\FakeIdGenerator;
use MyVendor\Todo\Service\ClockInterface;
use MyVendor\Todo\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on the connection the test rolls back, with the clock and ids of the `test` context. */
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
