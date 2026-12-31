<?php

declare(strict_types=1);

namespace MyVendor\Library\Fake;

use MyVendor\Library\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The ids of the `fake` context, so that a story on the database gives the same tree. */
final class FakeIdModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
