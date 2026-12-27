<?php

declare(strict_types=1);

namespace MyVendor\Event\Fake;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use Ray\Di\AbstractModule;

/** What changes from run to run, fixed: the clock and the key of the application links. */
final class FixedModule extends AbstractModule
{
    /** 2026-12-26 10:00 in Japan, the "today" of var/fake */
    public const string NOW = '2026-12-26T01:00:00Z';
    public const string TOKEN_KEY = 'key-for-tests-only-0123456789abcdef';

    public function __construct(
        private readonly string $now = self::NOW,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(DateTimeInterface::class)->toInstance(new DateTimeImmutable($this->now));
        $this->bind()->annotatedWith('token_key')->toInstance(self::TOKEN_KEY);
    }
}
