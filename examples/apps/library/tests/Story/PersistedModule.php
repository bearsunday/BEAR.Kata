<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use Aura\Sql\ExtendedPdo;
use Aura\Sql\ExtendedPdoInterface;
use DateTimeImmutable;
use DateTimeInterface;
use MyVendor\Library\Module\FakeModule;
use Override;
use Ray\Di\AbstractModule;

/** The SQL of var/db/sql on a copy of the test database, with the clock of the `fake` context. The ids are real. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly string $dsn,
        private readonly string $now = FakeModule::NOW,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ExtendedPdoInterface::class)->toInstance(new ExtendedPdo($this->dsn));
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable($this->now));
    }
}
