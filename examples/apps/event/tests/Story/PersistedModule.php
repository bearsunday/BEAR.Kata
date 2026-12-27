<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use Aura\Sql\ExtendedPdoInterface;
use MyVendor\Event\Fake\FixedModule;
use Override;
use Ray\Di\AbstractModule;

/** The SQL of var/db/sql on a copy of the test database, with the clock and the key of the `fake` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly string $dsn,
        private readonly string $now = FixedModule::NOW,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->install(new FixedModule($this->now));
        $this->bind(ExtendedPdoInterface::class)->toInstance((new TestDb())->connect($this->dsn));
    }
}
