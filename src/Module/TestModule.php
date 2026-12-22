<?php

declare(strict_types=1);

namespace BEAR\Kata\Module;

use BEAR\Kata\Fake\FakeVisitorAuthSessionProvider;
use BEAR\Kata\Service\Auth\AuthSessionInterface;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/**
 * Test-time overrides: installs FakeModule for database-less tests.
 *
 * Context `test-hal-api-app` or `test-app` loads this module.
 */
final class TestModule extends AbstractModule
{
    protected function configure(): void
    {
        $this->install(new FakeModule());
        $this->bind(AuthSessionInterface::class)->toProvider(FakeVisitorAuthSessionProvider::class)->in(Scope::SINGLETON);
    }
}
