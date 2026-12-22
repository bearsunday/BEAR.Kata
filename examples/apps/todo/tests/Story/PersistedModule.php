<?php

declare(strict_types=1);

namespace MyVendor\Todo\Story;

use Aura\Sql\ExtendedPdoInterface;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Todo\Fake\FakeIdGenerator;
use MyVendor\Todo\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on the connection the test rolls back, with the clock and ids of the `fake` context. */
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
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable('2026-01-15T09:00:00Z'));
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
